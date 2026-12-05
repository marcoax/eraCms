<?php

namespace Tests\Feature\Console;

use App\Console\Commands\Support\ModuleBuilder\ModuleGenerator;
use App\Console\Commands\Support\ModuleBuilder\ModulePlan;
use App\Console\Commands\Support\ModuleBuilder\ModuleSpec;
use App\eraCms\Tools\AdminUrl;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EraMakeModuleTest extends TestCase
{
    private const array SHARED_FILES = [
        ModuleGenerator::INSTALL_DUMP,
        ModuleGenerator::SECTION_CONFIG,
        ModuleGenerator::LABEL_FILES['it'],
        ModuleGenerator::LABEL_FILES['en'],
        ModuleGenerator::MEDIA_MODEL,
    ];

    private const array GENERATED_ENTITIES = ['Masterclass' => 'masterclasses', 'LessonPlan' => 'lesson_plans'];

    /**
     * @var array<string, string>
     */
    private array $originals = [];

    /**
     * Module paths that existed before the test: the teardown never deletes them.
     *
     * @var list<string>
     */
    private array $preexistingModulePaths = [];

    private string $specPath;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::SHARED_FILES as $path) {
            $this->originals[$path] = File::get(base_path($path));
        }

        $this->preexistingModulePaths = array_values(array_filter($this->modulePaths(), file_exists(...)));
        $this->specPath = tempnam(sys_get_temp_dir(), 'module-spec');
    }

    protected function tearDown(): void
    {
        foreach ($this->originals as $path => $content) {
            File::put(base_path($path), $content);
        }

        foreach (array_diff($this->modulePaths(), $this->preexistingModulePaths) as $path) {
            is_dir($path) ? File::deleteDirectory($path) : File::delete($path);
        }

        File::delete($this->specPath);

        parent::tearDown();
    }

    #[Test]
    public function it_lists_every_problem_of_an_invalid_spec_and_writes_nothing(): void
    {
        $this->writeSpec([
            'version' => 2,
            'entity' => 'masterclass',
            'colour' => 'red',
            'roles' => [],
            'labels' => ['it' => 'Masterclass'],
            'fields' => [
                ['name' => 'is_active', 'type' => 'boolean'],
                ['name' => 'Title', 'type' => 'string'],
                ['name' => 'price', 'type' => 'decimal', 'precision' => 4],
                ['name' => 'teacher_id', 'type' => 'belongsTo', 'model' => 'Teacher'],
                ['name' => 'notes', 'type' => 'markdown'],
                ['name' => 'course', 'type' => 'belongsTo', 'model' => 'Course'],
                ['name' => 'course_id', 'type' => 'integer'],
            ],
        ]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);

        foreach ([
            'version', 'entity', 'Unknown key [colour]', 'roles list is empty', 'labels.en',
            'is_active is always generated', 'fields.1.name', 'fields.2.scale', 'name the relation [teacher]',
            'model [Teacher] is not a model', 'fields.4.type', 'fields.6: the column [course_id] is already declared by fields.5',
        ] as $problem) {
            $this->assertStringContainsString($problem, $output);
        }

        $this->assertSharedFilesUntouched();
        $this->assertFileDoesNotExist(base_path('app/Models/Masterclass.php'));
    }

    #[Test]
    public function it_rejects_blank_roles_groups_and_sort_directions(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'roles' => ['su', ''], 'section' => '', 'order_by' => ['field' => 'id', 'direction' => '']]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('roles.1', $output);
        $this->assertStringContainsString('section field', $output);
        $this->assertStringContainsString('order by.direction', $output);
    }

    #[Test]
    public function it_rejects_an_undeclared_dashboard_group_before_writing_files(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'section' => 'agenda']);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString("Declare the Dashboard Group [agenda] under 'groups' in ".ModuleGenerator::SECTION_CONFIG, Artisan::output());
        $this->assertSharedFilesUntouched();
        $this->assertFileDoesNotExist(base_path('app/Models/Masterclass.php'));
    }

    #[Test]
    public function it_rejects_blank_flags_instead_of_reading_them_as_true(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'builder' => ' ', 'fields' => [['name' => 'title', 'type' => 'string', 'required' => ' ', 'nullable' => ' ']]]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('builder field', $output);
        $this->assertStringContainsString('fields.0.required', $output);
        $this->assertStringContainsString('fields.0.nullable', $output);
    }

    #[Test]
    public function generated_number_fields_accept_only_what_the_column_stores(): void
    {
        $spec = ModuleSpec::fromArray([...$this->masterclassSpec(), 'fields' => [
            ['name' => 'seats', 'type' => 'integer', 'required' => true],
            ['name' => 'ratio', 'type' => 'decimal', 'precision' => 2, 'scale' => 2],
        ]]);
        [$seats, $ratio] = $spec->fields;

        $passes = fn (array $rules, mixed $value): bool => Validator::make(['value' => $value], ['value' => $rules])->passes();

        $this->assertTrue($passes($seats->numberValidation(), '12'));
        $this->assertFalse($passes($seats->numberValidation(), '1.5'));
        $this->assertTrue($passes($ratio->numberValidation(), '0.99'));
        $this->assertTrue($passes($ratio->numberValidation(), '-0.5'));
        $this->assertTrue($passes($ratio->numberValidation(), null));
        $this->assertFalse($passes($ratio->numberValidation(), '100.00'));
        $this->assertFalse($passes($ratio->numberValidation(), '0.999'));
        $this->assertStringContainsString("validation: ['nullable', 'decimal:0,2', 'between:-0.99,0.99']", $ratio->formExpression('lesson_plans'));
    }

    #[Test]
    public function it_rejects_labels_the_admin_would_compile_as_vue_expressions(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'labels' => ['it' => 'Corsi {{ 7 * 7 }}', 'en' => 'Courses }}']]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('labels.it: remove the {{ and }} delimiters', $output);
        $this->assertStringContainsString('labels.en: remove the {{ and }} delimiters', $output);
    }

    #[Test]
    public function it_rejects_markup_in_labels_the_admin_renders_as_raw_html(): void
    {
        $spec = $this->masterclassSpec();
        $spec['labels'] = ['it' => 'Corsi <b>', 'en' => 'Courses'];
        $spec['fields'][1]['label'] = ['it' => '<img src=x onerror=alert(1)>', 'en' => 'Title >'];
        $this->writeSpec($spec);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);

        foreach (['labels.it', 'fields.1.label.it', 'fields.1.label.en'] as $path) {
            $this->assertStringContainsString("$path: remove the < and > characters", $output);
        }

        $this->assertStringNotContainsString('labels.en: remove the < and >', $output);
    }

    #[Test]
    public function it_rejects_control_characters_in_any_spec_string(): void
    {
        $this->writeSpec([
            ...$this->masterclassSpec(),
            'entity' => "Masterclass\n",
            'labels' => ['it' => "Master\n    ],", 'en' => 'Masterclasses'],
            'roles' => ["su\t"],
            'fields' => [['name' => 'category', 'type' => 'belongsTo', 'model' => 'Domain', 'domain' => "master\nclass"]],
        ]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);

        foreach (['entity', 'labels.it', 'roles.0', 'fields.0.domain'] as $path) {
            $this->assertStringContainsString("$path: remove the control characters", $output);
        }
    }

    #[Test]
    public function it_rejects_relation_names_that_collide_with_methods_of_the_generated_model(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'fields' => [
            ['name' => 'query', 'type' => 'belongsTo', 'model' => 'Domain'],
            ['name' => 'newfactory', 'type' => 'belongsTo', 'model' => 'Domain'],
            ['name' => 'getfieldspec', 'type' => 'belongsTo', 'model' => 'Domain'],
        ]]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('fields.0: the relation [query] would override query()', $output);
        $this->assertStringContainsString('fields.1: the relation [newfactory] would override newFactory()', $output);
        $this->assertStringContainsString('fields.2: the relation [getfieldspec] would override getFieldSpec()', $output);
    }

    #[Test]
    public function with_a_cover_image_it_rejects_relation_names_that_collide_with_mediable_methods(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'fields' => [
            ['name' => 'image', 'type' => 'image'],
            ['name' => 'imagemedia', 'type' => 'belongsTo', 'model' => 'Domain'],
            ['name' => 'gallery', 'type' => 'belongsTo', 'model' => 'Domain'],
            ['name' => 'imagemediafilename', 'type' => 'belongsTo', 'model' => 'Domain'],
        ]]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('fields.1: the relation [imagemedia] would override imageMedia()', $output);
        $this->assertStringContainsString('fields.2: the relation [gallery] would override gallery()', $output);
        $this->assertStringContainsString('fields.3: the relation [imagemediafilename] would override imageMediaFileName()', $output);
    }

    #[Test]
    public function the_domain_option_is_rejected_on_a_relation_to_another_model(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'fields' => [
            ['name' => 'category', 'type' => 'belongsTo', 'model' => 'Category', 'domain' => 'masterclass'],
        ]]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('fields.0: the domain option filters a relation to Domain; remove it from the Category relation.', Artisan::output());
    }

    #[Test]
    public function a_field_label_rejects_an_unknown_locale_key(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'fields' => [
            ['name' => 'title', 'type' => 'string', 'label' => ['itt' => 'Titolo']],
        ]]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('fields.0.label', Artisan::output());
    }

    #[Test]
    public function it_accepts_a_spec_whose_fields_are_all_optional(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'fields' => [['name' => 'title', 'type' => 'string']]]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);

        $this->assertSame(0, $exitCode, Artisan::output());
    }

    #[Test]
    public function it_reports_the_model_table_and_section_collisions(): void
    {
        Config::set('eraCms.admin.list.section', []);
        $this->writeSpec([...$this->masterclassSpec(), 'entity' => 'Course']);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The model class App\\Models\\Course already exists', $output);
        $this->assertStringContainsString('The table [courses] is already created by database/migrations/', $output);
        $this->assertStringContainsString('The table [courses] already exists in db/era_install.sql', $output);
        $this->assertStringContainsString('The Admin Section [courses] already exists', $output);
        $this->assertSharedFilesUntouched();
    }

    #[Test]
    public function it_reports_section_and_label_keys_declared_with_double_quotes(): void
    {
        $edited = [
            ModuleGenerator::SECTION_CONFIG => ["    'section' => [", '        "masterclasses" => [\'model\' => \'Masterclass\'],'],
            ModuleGenerator::LABEL_FILES['it'] => ["    'models' => [", '        "masterclasses" => \'Masterclass\','],
            ModuleGenerator::LABEL_FILES['en'] => ["    'models' => [", '        "masterclasses" => \'Masterclasses\','],
        ];

        foreach ($edited as $path => [$anchor, $line]) {
            $content = Str::replaceFirst($anchor, $anchor."\n".$line, $this->originals[$path]);
            File::put(base_path($path), $content);
            $edited[$path] = $content;
        }

        $this->writeSpec($this->masterclassSpec());

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('The Admin Section [masterclasses] already exists', $output);
        $this->assertStringContainsString('The label admin.models.masterclasses already exists in '.ModuleGenerator::LABEL_FILES['it'], $output);
        $this->assertStringContainsString('The label admin.models.masterclasses already exists in '.ModuleGenerator::LABEL_FILES['en'], $output);

        foreach ($edited as $path => $content) {
            $this->assertSame($content, File::get(base_path($path)), "$path was modified.");
        }
    }

    #[Test]
    public function the_dry_run_shows_the_plan_and_writes_nothing(): void
    {
        $this->writeSpec($this->masterclassSpec());

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('table masterclasses, Admin Section masterclasses in the cms group', $output);
        $this->assertStringContainsString('+ app/Models/Masterclass.php', $output);
        $this->assertStringContainsString('~ config/eraCms/admin/list.php', $output);
        $this->assertMatchesRegularExpression('/\|\s+id\s+\|\s+id\s+\|\s+no\s+\|\s+\|\s+-\s+\|/', $output);
        $this->assertMatchesRegularExpression('/\|\s+id\s+\|.*\n\|\s+category_id\s+\|\s+belongsTo\s+\|\s+yes\s+\|\s+\|\s+RelationObject::category\(\)/', $output);
        $this->assertMatchesRegularExpression('/image_media_id\s+\|\s+image\s+\|\s+yes\s+\|\s+\|\s+FileManagerObject \(Cover Image\)/', $output);
        $this->assertMatchesRegularExpression('/published_at\s+\|\s+publicationDate\s+\|\s+yes\s+\|/', $output);
        $this->assertStringContainsString('~ '.ModuleGenerator::MEDIA_MODEL, $output);
        $this->assertStringContainsString('Label admin.label.organizer (it): Organizer', $output);
        $this->assertStringContainsString('Builder: MasterclassBuilder::published() uses FiltersByPublicationDate on published_at', $output);
        $this->assertMatchesRegularExpression('/is_active\s+\|\s+boolean\s+\|\s+no\s+\|\s+1\s+\|\s+CheckBoxObject/', $output);
        $this->assertMatchesRegularExpression('/updated_at\s+\|\s+timestamp\s+\|\s+yes\s+\|/', $output);
        $this->assertStringContainsString('Default order_by: id DESC', $output);
        $this->assertSharedFilesUntouched();
        $this->assertFileDoesNotExist(base_path('app/Models/Masterclass.php'));
    }

    #[Test]
    public function it_prints_the_plan_as_json(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'roles' => ['<info>editors</info>']]);

        Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true, '--json' => true]);
        $plan = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('masterclasses', $plan['table']);
        $this->assertSame(['<info>editors</info>'], $plan['roles']);
        $this->assertContains('tests/Feature/Admin/MasterclassAdminTest.php', $plan['create']);
        $this->assertSame(['name' => 'id', 'type' => 'id', 'nullable' => false, 'default' => null], $plan['columns'][0]);
        $this->assertSame([
            ['name' => 'is_active', 'type' => 'boolean', 'nullable' => false, 'default' => '1'],
            ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => true, 'default' => null],
            ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => true, 'default' => null],
        ], array_slice($plan['columns'], -3));
        $this->assertSame(['section' => 'cms', 'order_by' => 'id DESC'], $plan['defaults']);
        $this->assertSharedFilesUntouched();
    }

    #[Test]
    public function a_category_relation_is_declared_with_its_named_constructor_and_comes_first(): void
    {
        $plan = $this->plan($this->masterclassSpec());

        $this->assertStringContainsString(
            "->addId()\n            ->add('category_id', RelationObject::category(), 'category')\n            ->add('organizer_id', RelationObject::domain(",
            $plan->creates['app/Models/Masterclass.php'],
        );
        $this->assertStringContainsString(
            "'id',\n                'category' => ['type' => 'relation', 'relation' => 'category', 'field' => 'title'],\n                'organizer' =>",
            $plan->modifies[ModuleGenerator::SECTION_CONFIG],
        );

        $required = $this->plan([...$this->masterclassSpec(), 'fields' => [['name' => 'category', 'type' => 'belongsTo', 'model' => 'Category', 'required' => true]]]);
        $this->assertStringContainsString("->add('category_id', RelationObject::category(['required' => true]), 'category')", $required->creates['app/Models/Masterclass.php']);
    }

    #[Test]
    public function every_field_gets_its_missing_label_in_alphabetical_position(): void
    {
        $plan = $this->plan([...$this->masterclassSpec(), 'fields' => [
            ['name' => 'title', 'type' => 'string'],
            ['name' => 'organizer', 'type' => 'belongsTo', 'model' => 'Domain'],
            ['name' => 'brochure', 'type' => 'document', 'label' => ['it' => 'Locandina', 'en' => 'Leaflet']],
        ]]);

        foreach (ModuleGenerator::LABEL_FILES as $locale => $path) {
            $original = $this->labelKeys($this->originals[$path]);
            $modified = $this->labelKeys($plan->modifies[$path]);

            $this->assertSame([...$original, 'brochure', 'organizer'], [...array_diff($modified, ['brochure', 'organizer']), 'brochure', 'organizer'], "$path changed other labels.");
            $this->assertSame(1, array_count_values($modified)['title'], "$path duplicated an existing label.");

            foreach (['brochure', 'organizer'] as $key) {
                $position = array_search($key, $modified, true);
                $this->assertLessThan(0, strcmp($modified[$position - 1], $key), "$path: [$key] follows [{$modified[$position - 1]}].");
                $this->assertGreaterThan(0, strcmp($modified[$position + 1], $key), "$path: [$key] precedes [{$modified[$position + 1]}].");
            }
        }

        $this->assertStringContainsString("'brochure' => 'Locandina',", $plan->modifies[ModuleGenerator::LABEL_FILES['it']]);
        $this->assertStringContainsString("'organizer' => 'Organizer',", $plan->modifies[ModuleGenerator::LABEL_FILES['it']]);
        $this->assertStringContainsString("'brochure' => 'Leaflet',", $plan->modifies[ModuleGenerator::LABEL_FILES['en']]);
    }

    #[Test]
    public function an_image_field_is_a_cover_image_from_the_media_library(): void
    {
        $plan = $this->plan([...$this->masterclassSpec(), 'fields' => [['name' => 'image', 'type' => 'image', 'required' => true]]]);
        $model = $plan->creates['app/Models/Masterclass.php'];

        $this->assertStringContainsString("    use HasFactory;\n\n    use Mediable;\n", $model);
        $this->assertStringContainsString("->add('image_media_id', new FileManagerObject(required: true, collection: 'images'), 'image')", $model);
        $this->assertStringContainsString(
            "\$table->unsignedInteger('image_media_id')->nullable();\n            \$table->foreign('image_media_id')->references('id')->on('media')->nullOnDelete();",
            (string) collect($plan->creates)->first(fn (string $content, string $path): bool => str_starts_with($path, 'database/migrations/')),
        );
        $this->assertStringContainsString('REFERENCES `media` (`id`) ON DELETE SET NULL', $plan->modifies[ModuleGenerator::INSTALL_DUMP]);
        $this->assertStringContainsString("'image' => ['type' => 'relation_image', 'relation' => 'imageMedia', 'field' => 'file_name'],", $plan->modifies[ModuleGenerator::SECTION_CONFIG]);
        $this->assertStringContainsString("'image_media_id' => Media::factory()->library(),", $plan->creates['database/factories/MasterclassFactory.php']);
        $this->assertOnlyInserted($this->originals[ModuleGenerator::MEDIA_MODEL], $plan->modifies[ModuleGenerator::MEDIA_MODEL], ModuleGenerator::MEDIA_MODEL);
        $this->assertStringContainsString("        'masterclasses' => 'image_media_id',\n    ];", $plan->modifies[ModuleGenerator::MEDIA_MODEL]);
    }

    #[Test]
    public function a_publication_date_field_creates_published_at_and_filters_the_builder(): void
    {
        $spec = [...$this->masterclassSpec(), 'fields' => [['name' => 'published_at', 'type' => 'publicationDate']]];
        $plan = $this->plan($spec);
        $builder = $plan->creates['app/eraCms/Builders/MasterclassBuilder.php'] ?? '';

        $this->assertStringContainsString(
            "\$table->date('published_at')->nullable();",
            (string) collect($plan->creates)->first(fn (string $content, string $path): bool => str_starts_with($path, 'database/migrations/')),
        );
        $this->assertStringContainsString('#[UseEloquentBuilder(MasterclassBuilder::class)]', $plan->creates['app/Models/Masterclass.php']);
        $this->assertStringContainsString('    use FiltersByPublicationDate;', $builder);
        $this->assertStringContainsString('return $this->active()->publicationDateReached();', $builder);
        $this->assertArrayNotHasKey('builder', $plan->toArray()['defaults']);
    }

    #[Test]
    public function fields_with_a_fixed_column_reject_another_name_or_a_required_column(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'fields' => [
            ['name' => 'cover', 'type' => 'image'],
            ['name' => 'published_at', 'type' => 'publicationDate', 'nullable' => false],
        ]]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('fields.0: name the image field [image]', $output);
        $this->assertStringContainsString('fields.1: a publicationDate column is always nullable', $output);
    }

    #[Test]
    public function fields_with_a_fixed_column_reject_every_false_nullable_value(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'fields' => [
            ['name' => 'image', 'type' => 'image', 'nullable' => '0'],
            ['name' => 'published_at', 'type' => 'publicationDate', 'nullable' => 0],
        ]]);

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath, '--dry-run' => true]);
        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('fields.0: a image column is always nullable; use required for the form.', $output);
        $this->assertStringContainsString('fields.1: a publicationDate column is always nullable', $output);
    }

    #[Test]
    public function the_factory_creates_a_related_record_only_for_a_required_relation(): void
    {
        $factory = $this->plan($this->masterclassSpec())->creates['database/factories/MasterclassFactory.php'];

        $this->assertStringContainsString("'category_id' => null,", $factory);
        $this->assertStringNotContainsString('use App\Models\Category;', $factory);
        $this->assertStringContainsString("'organizer_id' => Domain::factory(),", $factory);
        $this->assertStringContainsString("'image_media_id' => null,", $factory);
    }

    #[Test]
    public function it_generates_a_module_whose_admin_test_passes(): void
    {
        $this->writeSpec([...$this->masterclassSpec(), 'builder' => true]);

        $this->artisan('eracms:make-module', ['--spec' => $this->specPath])->assertSuccessful();

        $generated = [
            ...File::glob(base_path('database/migrations/*_create_masterclasses_table.php')),
            base_path('app/Models/Masterclass.php'),
            base_path('app/eraCms/Builders/MasterclassBuilder.php'),
            base_path('database/factories/MasterclassFactory.php'),
            base_path('tests/Feature/Admin/MasterclassAdminTest.php'),
        ];
        $this->assertCount(5, $generated);

        $dump = File::get(base_path(ModuleGenerator::INSTALL_DUMP));
        $registeredMigration = "/,\\(\\d+,'\\d{4}_\\d{2}_\\d{2}_\\d{6}_create_masterclasses_table',\\d+\\);/";
        $this->assertMatchesRegularExpression($registeredMigration, $dump);
        $this->assertOnlyInserted($this->originals[ModuleGenerator::INSTALL_DUMP], (string) preg_replace($registeredMigration, ';', $dump), ModuleGenerator::INSTALL_DUMP);

        foreach ([ModuleGenerator::SECTION_CONFIG, ...ModuleGenerator::LABEL_FILES, ModuleGenerator::MEDIA_MODEL] as $path) {
            $this->assertOnlyInserted($this->originals[$path], File::get(base_path($path)), $path);
        }

        $pint = Process::path(base_path())->run([base_path('vendor/bin/pint'), '--test', ...$generated]);
        $this->assertTrue($pint->successful(), $pint->output());

        $adminTest = Process::path(base_path())->timeout(300)->run([PHP_BINARY, 'vendor/bin/phpunit', 'tests/Feature/Admin/MasterclassAdminTest.php']);
        $this->assertTrue($adminTest->successful(), $adminTest->output());
        $this->assertStringContainsString('OK (7 tests', $adminTest->output());
    }

    #[Test]
    public function a_multi_word_module_registers_the_section_and_label_keys_the_admin_derives(): void
    {
        $this->writeSpec([
            'version' => 1,
            'entity' => 'LessonPlan',
            'roles' => ["Editors' team"],
            'labels' => ['it' => 'Piani di lezione', 'en' => 'Lesson plans'],
            'fields' => [
                ['name' => 'title', 'type' => 'string'],
                ['name' => 'ratio', 'type' => 'decimal', 'precision' => 2, 'scale' => 2],
            ],
        ]);

        $this->artisan('eracms:make-module', ['--spec' => $this->specPath])->assertSuccessful();

        $derivedKey = strtolower(Str::plural('LessonPlan'));
        $this->assertStringEndsWith('/'.$derivedKey, app(AdminUrl::class)->to('/list', 'LessonPlan'));
        $this->assertArrayHasKey($derivedKey, (array) Config::get('eraCms.admin.list.section'));
        $this->assertSame('Lesson plans', (require base_path(ModuleGenerator::LABEL_FILES['en']))['models'][$derivedKey]);
        $this->assertCount(1, File::glob(base_path('database/migrations/*_create_lesson_plans_table.php')));

        $factory = Factory::factoryForModel('App\Models\LessonPlan');
        foreach ($factory->count(20)->raw() as $attributes) {
            $validator = Validator::make($attributes, ['ratio' => ['required', 'decimal:0,2', 'between:-0.99,0.99']]);
            $this->assertTrue($validator->passes(), 'Factory ratio must fit DECIMAL(2,2): '.json_encode($attributes['ratio']));
        }

        $generatedTest = File::get(base_path('tests/Feature/Admin/LessonPlanAdminTest.php'));
        $this->assertStringContainsString("'ratio' => '0.50'", $generatedTest);
        $this->assertStringContainsString("'ratio' => '0.75'", $generatedTest);

        $adminTest = Process::path(base_path())->timeout(300)->run([PHP_BINARY, 'vendor/bin/phpunit', 'tests/Feature/Admin/LessonPlanAdminTest.php']);
        $this->assertTrue($adminTest->successful(), $adminTest->output());
        $this->assertStringContainsString('OK (6 tests', $adminTest->output());
    }

    #[Test]
    public function a_failed_write_rolls_back_every_file(): void
    {
        File::makeDirectory(base_path('tests/Feature/Admin/MasterclassAdminTest.php'));
        $this->writeSpec($this->masterclassSpec());

        $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath]);

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('rolled back', Artisan::output());
        $this->assertFileDoesNotExist(base_path('app/Models/Masterclass.php'));
        $this->assertFileDoesNotExist(base_path('database/factories/MasterclassFactory.php'));
        $this->assertSame([], File::glob(base_path('database/migrations/*_create_masterclasses_table.php')));
        $this->assertSharedFilesUntouched();
    }

    #[Test]
    public function a_failed_restore_still_removes_the_generated_files_and_names_the_file(): void
    {
        $label = base_path(ModuleGenerator::LABEL_FILES['en']);
        $permissions = fileperms($label) & 0777;
        chmod($label, 0444);
        $this->writeSpec($this->masterclassSpec());

        try {
            $exitCode = Artisan::call('eracms:make-module', ['--spec' => $this->specPath]);
        } finally {
            chmod($label, $permissions);
        }

        $output = Artisan::output();

        $this->assertSame(1, $exitCode);
        $this->assertStringContainsString('could not be rolled back', $output);
        $this->assertStringContainsString('could not restore '.ModuleGenerator::LABEL_FILES['en'], $output);
        $this->assertFileDoesNotExist(base_path('app/Models/Masterclass.php'));
        $this->assertFileDoesNotExist(base_path('tests/Feature/Admin/MasterclassAdminTest.php'));
        $this->assertSame([], File::glob(base_path('database/migrations/*_create_masterclasses_table.php')));
        $this->assertSharedFilesUntouched();
    }

    /**
     * @return list<string>
     */
    private function modulePaths(): array
    {
        $paths = [];

        foreach (self::GENERATED_ENTITIES as $entity => $table) {
            $paths = [
                ...$paths,
                ...File::glob(base_path("database/migrations/*_create_{$table}_table.php")),
                base_path("app/Models/$entity.php"),
                base_path("app/eraCms/Builders/{$entity}Builder.php"),
                base_path("database/factories/{$entity}Factory.php"),
                base_path("tests/Feature/Admin/{$entity}AdminTest.php"),
            ];
        }

        return $paths;
    }

    /**
     * @return array<string, mixed>
     */
    private function masterclassSpec(): array
    {
        return [
            'version' => 1,
            'entity' => 'Masterclass',
            'roles' => ['su', 'admin'],
            'labels' => ['it' => 'Masterclass', 'en' => 'Masterclasses'],
            'fields' => [
                ['name' => 'organizer', 'type' => 'belongsTo', 'model' => 'Domain', 'domain' => 'masterclass', 'required' => true],
                ['name' => 'title', 'type' => 'string', 'required' => true],
                ['name' => 'category', 'type' => 'belongsTo', 'model' => 'Category'],
                ['name' => 'published_at', 'type' => 'publicationDate'],
                ['name' => 'date_start', 'type' => 'date', 'required' => true],
                ['name' => 'starts_at', 'type' => 'datetime'],
                ['name' => 'price', 'type' => 'decimal', 'precision' => 8, 'scale' => 2],
                ['name' => 'contact_email', 'type' => 'email'],
                ['name' => 'description', 'type' => 'html'],
                ['name' => 'image', 'type' => 'image'],
                ['name' => 'brochure', 'type' => 'document'],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function plan(array $spec): ModulePlan
    {
        return new ModuleGenerator(base_path())->plan(ModuleSpec::fromArray($spec), '2026_01_01_000000');
    }

    /**
     * @return list<string>
     */
    private function labelKeys(string $languageFile): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'labels');
        File::put($path, $languageFile);

        try {
            return array_keys((require $path)['label']);
        } finally {
            File::delete($path);
        }
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    private function writeSpec(array $spec): void
    {
        File::put($this->specPath, (string) json_encode($spec));
    }

    private function assertSharedFilesUntouched(): void
    {
        foreach ($this->originals as $path => $content) {
            $this->assertSame($content, File::get(base_path($path)), "$path was modified.");
        }
    }

    /**
     * Asserts the new content is the original with lines inserted, none removed or reordered.
     */
    private function assertOnlyInserted(string $original, string $modified, string $path): void
    {
        $originalLines = explode("\n", $original);
        $modifiedLines = explode("\n", $modified);
        $kept = 0;

        foreach ($modifiedLines as $line) {
            if ($kept < count($originalLines) && $line === $originalLines[$kept]) {
                $kept++;
            }
        }

        $this->assertSame(count($originalLines), $kept, "$path lost or reordered original lines.");
        $this->assertGreaterThan(count($originalLines), count($modifiedLines), "$path gained no lines.");
    }
}
