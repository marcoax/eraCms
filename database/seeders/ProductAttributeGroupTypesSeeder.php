<?php

namespace Database\Seeders;

use App\Models\ProductAttributeGroupType;
use Illuminate\Database\Seeder;

class ProductAttributeGroupTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->createDefaultProductAttributeGroupTypes();
    }

    private function createDefaultProductAttributeGroupTypes()
    {
        $textField = ProductAttributeGroupType::create([
            'code' => 'text',
        ]);
        $textField->translateOrNew('en')->title = 'Text field';
        $textField->translateOrNew('it')->title = 'Campo di testo';
        $textField->save();

        $select = ProductAttributeGroupType::create([
            'code' => 'dropdown',
        ]);
        $select->translateOrNew('en')->title = 'Dropdown';
        $select->translateOrNew('it')->title = 'Dropdown';
        $select->save();

        $color = ProductAttributeGroupType::create([
            'code' => 'color',
        ]);
        $color->translateOrNew('en')->title = 'Color';
        $color->translateOrNew('it')->title = 'Colori';
        $color->save();
    }
}
