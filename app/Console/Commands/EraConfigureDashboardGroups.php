<?php

namespace App\Console\Commands;

use App\Console\Commands\Support\DashboardGroupsFile;
use App\eraCms\Domain\Admin\AdminSectionConfig;
use App\eraCms\Domain\Admin\DashboardGroup;
use Illuminate\Console\Command;

use function Laravel\Prompts\multiselect;

class EraConfigureDashboardGroups extends Command
{
    /**
     * The groups the prompt leaves out, so this command never hides them; a `hidden` flag written
     * by hand on their declaration still applies.
     *
     * @var list<string>
     */
    private const array GROUPS_EXCLUDED_FROM_PROMPT = ['cms', 'media', 'admincms'];

    /**
     * The Admin Sections the prompt offers on their own, before the groups, so one can be hidden
     * while the rest of its group shows. A hidden group still hides them, whatever their own flag.
     *
     * @var list<string>
     */
    private const array SECTIONS_OFFERED_IN_PROMPT = ['projects', 'products', 'api_docs'];

    /**
     * @var string
     */
    protected $signature = 'eracms:configure-dashboard-groups';

    /**
     * @var string
     */
    protected $description = 'Choose the Dashboard Groups and Admin Sections shown in the admin dashboard and sidebar (hidden flags in config/eraCms/admin/list.php)';

    /**
     * Offers the Projects and Products sections, then every declared group but cms, media and
     * admincms, each checked unless hidden, and writes only the flags whose choice changed. Runs
     * only locally: list.php is committed, so the choice reaches production with the code.
     */
    public function handle(): int
    {
        if (! $this->getLaravel()->isLocal()) {
            $this->error('eracms:configure-dashboard-groups runs only in a local environment: config/eraCms/admin/list.php is committed, so change it locally and deploy it.');

            return self::FAILURE;
        }

        $file = new DashboardGroupsFile(config_path('eraCms/admin/list.php'));
        $sections = array_intersect_key($file->sections(), array_flip(self::SECTIONS_OFFERED_IN_PROMPT));
        $groups = array_filter($file->groups(), fn (DashboardGroup $group): bool => ! in_array($group->code, self::GROUPS_EXCLUDED_FROM_PROMPT, true));

        if ($sections === [] && $groups === []) {
            return self::SUCCESS;
        }

        $options = [
            ...array_map(fn (DashboardGroup $group): string => $group->label(), $groups),
            ...array_map(fn (AdminSectionConfig $section): string => $section->label(), $sections),
        ];

        $visible = multiselect(
            label: 'Dashboard Groups and Admin Sections to show in the dashboard and the sidebar',
            options: $options,
            default: array_keys([
                ...array_filter($sections, fn (AdminSectionConfig $section): bool => ! $section->isHidden()),
                ...array_filter($groups, fn (DashboardGroup $group): bool => ! $group->isHidden()),
            ]),
            scroll: count($options),
        );

        $sectionChanges = $this->changes($sections, $visible, fn (AdminSectionConfig $section): bool => $section->isHidden());
        $groupChanges = $this->changes($groups, $visible, fn (DashboardGroup $group): bool => $group->isHidden());

        $failed = $sectionChanges === [] && $groupChanges === []
            ? ['groups' => [], 'sections' => []]
            : $file->write($groupChanges, $sectionChanges);

        foreach ($failed['sections'] as $failedSection) {
            $this->error("The Admin Section [{$failedSection}] could not be updated in config/eraCms/admin/list.php: {$this->manualEdit($sectionChanges[$failedSection], "after its 'section' entry")} by hand.");
        }

        foreach ($failed['groups'] as $failedGroup) {
            $this->error("The Dashboard Group [{$failedGroup}] could not be updated in config/eraCms/admin/list.php: {$this->manualEdit($groupChanges[$failedGroup], 'on its declaration')} by hand.");
        }

        return $failed === ['groups' => [], 'sections' => []] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @template TEntry
     *
     * @param  array<string, TEntry>  $entries
     * @param  array<int|string>  $visible  the codes left checked
     * @param  callable(TEntry): bool  $isHidden
     * @return array<string, bool> the hidden flag of each entry whose choice changed
     */
    private function changes(array $entries, array $visible, callable $isHidden): array
    {
        $changes = [];

        foreach ($entries as $code => $entry) {
            $hidden = ! in_array($code, $visible, true);

            if ($hidden !== $isHidden($entry)) {
                $changes[$code] = $hidden;
            }
        }

        return $changes;
    }

    private function manualEdit(bool $hidden, string $where): string
    {
        return $hidden ? "set 'hidden' => true {$where}" : "remove 'hidden' from its declaration";
    }
}
