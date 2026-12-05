<?php

namespace Tests\Unit\Core;

use App\eraCms\Tools\CodeGeneratorHelper;
use App\Models\Example;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CodeGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    #[Test]
    public function its_possible_generate_a_password()
    {
        $options = [
            'length' => '15',
            'unique' => false,
            'label' => 'Genera Password',
            'usePrefix' => false,
            'type' => 'password',
        ];
        $password = (new CodeGeneratorHelper)->handleGenerator($options);

        $this->assertEquals(15, strlen($password));

    }

    #[Test]
    public function string_contains_number_letter_special_char(): void
    {
        $options = [
            'length' => '15',
            'unique' => false,
            'label' => 'Genera Password',
            'usePrefix' => false,
            'type' => 'password',
        ];
        $string = (new CodeGeneratorHelper)->handleGenerator($options);

        // Check if the string contains at least one number
        $this->assertMatchesRegularExpression('/\d/', $string, 'No number found in the string');

        // Check if the string contains at least one letter
        $this->assertMatchesRegularExpression('/[a-zA-Z]/', $string, 'No letter found in the string');

        // Check if the string contains at least one special character
        $this->assertMatchesRegularExpression('/[\W]/', $string, 'No special character found in the string');
    }

    #[Test]
    public function its_possible_generate_an_unique_code(): void
    {
        $options = [
            'length' => '10',
            'unique' => true,
            'model' => Example::class,
            'field' => 'code',
            'type' => 'string',
        ];
        $code = (new CodeGeneratorHelper)->handleGenerator($options);
        // Check if the string contains at least one letter
        $this->assertMatchesRegularExpression('/[a-zA-Z]/', $code, 'No letter found in the string');

        // Check if the string not contains at least one number
        $this->assertDoesNotMatchRegularExpression('/\d/', $code, 'No number found in the string');

        $this->assertEquals(10, strlen($code));

    }

    #[Test]
    public function the_password_type_draws_from_every_character_class(): void
    {
        $password = (new CodeGeneratorHelper)->handleGenerator([
            'length' => 40,
            'unique' => false,
            'usePrefix' => false,
            'type' => 'password',
        ]);

        $this->assertMatchesRegularExpression('/[a-z]/', $password, 'No lowercase letter found in the string');
        $this->assertMatchesRegularExpression('/[A-Z]/', $password, 'No uppercase letter found in the string');
        $this->assertMatchesRegularExpression('/\d/', $password, 'No number found in the string');
        $this->assertMatchesRegularExpression('/[!?$*#^\-_~()\[\]{}.,:;<>&%@]/', $password, 'No special character found in the string');
    }

    #[Test]
    public function password_character_positions_are_independent_of_the_mt19937_seed(): void
    {
        $generator = new CodeGeneratorHelper;
        $classes = ['/\d/', '/[A-Z]/', '/[a-z]/', '/[^a-zA-Z0-9]/'];
        $positions = [[], [], [], []];

        try {
            for ($draw = 0; $draw < 100; $draw++) {
                mt_srand(483);
                $password = $generator->handleGenerator(['type' => 'password', 'length' => 4]);

                $this->assertSame(4, strlen($password));
                foreach ($classes as $index => $pattern) {
                    $this->assertSame(1, preg_match($pattern, $password, $matches, PREG_OFFSET_CAPTURE));
                    $positions[$index][$matches[0][1]] = true;
                }
            }
        } finally {
            mt_srand();
        }

        foreach ($positions as $index => $observed) {
            $this->assertGreaterThan(1, count($observed), 'Fixed position for character class '.$classes[$index]);
        }
    }

    #[Test]
    public function an_unknown_type_yields_digits_and_uppercase_letters(): void
    {
        $code = (new CodeGeneratorHelper)->handleGenerator([
            'length' => 40,
            'unique' => false,
            'usePrefix' => false,
            'type' => 'nonsense',
        ]);

        $this->assertMatchesRegularExpression('/^[0-9A-Z]{40}$/', $code);
    }

    #[Test]
    public function it_refuses_a_length_shorter_than_the_required_character_classes(): void
    {
        $options = [
            'length' => 3,
            'unique' => false,
            'usePrefix' => false,
            'type' => 'password',
        ];

        $this->expectException(\InvalidArgumentException::class);

        (new CodeGeneratorHelper)->handleGenerator($options);
    }

    #[Test]
    public function two_calls_on_the_same_instance_do_not_influence_each_other(): void
    {
        $generator = new CodeGeneratorHelper;

        $generator->handleGenerator([
            'length' => 15,
            'unique' => false,
            'usePrefix' => false,
            'type' => 'password',
        ]);

        $number = $generator->handleGenerator([
            'length' => 15,
            'unique' => false,
            'usePrefix' => false,
            'type' => 'number',
        ]);

        $this->assertMatchesRegularExpression('/^\d{15}$/', $number);
    }
}
