<?php

namespace App\eraCms\Domain\Product\Support;

use App\Models\Product;

class ProductCombinationGenerator
{
    /**
     * @var Product
     */
    private $product = null;

    public array $combinationsBag = [];

    /**
     * @param  array  $combination(attribute_id  list)
     */
    public function addVariant(array $combination)
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to update the product variant. Call ProductManager::for($product) first.');
        }

        if (! empty($combination)) {
            sort($combination);
            $variant = $this->product->addVariant();
            if ($variant) {
                $variant->saveCombination($combination);
            }
        }
    }

    public function generateMultipleCombination($combination)
    {
        if (is_null($this->product)) {
            throw new \RuntimeException('Error, unable to update the product variant. Call ProductManager::for($product) first.');
        }

        $this->populateCombinationsBag();
        $generatedCombinations = $this->generateCombinations($combination);

        foreach ($generatedCombinations as $combination) {
            if ($combination && ! $this->checkIfCombinationExists($combination)) {
                $this->addVariant($combination);
            }
        }
    }

    /**
     * @param  null  $value
     * @param  int  $i
     */
    public function generateCombinations(array $data, array &$all = [], array $group = [], $value = null, $i = 0): array
    {
        $keys = array_keys($data);
        if (isset($value) === true) {
            array_push($group, $value);
        }

        if ($i >= count($data)) {
            array_push($all, $group);
        } else {
            $currentKey = $keys[$i];
            $currentElement = $data[$currentKey];
            foreach ($currentElement as $val) {
                $this->generateCombinations($data, $all, $group, $val, $i + 1);
            }
        }

        return $all;
    }

    /**
     * This method is used to populate the array
     * whit all the product combinations in stringy format.
     * (eg 1_3_7).
     */
    private function populateCombinationsBag()
    {
        $variants = $this->product->variants()->get();
        foreach ($variants as $variant) {
            $combination_string = $variant->combinations()
                ->get()
                ->sortBy('id')
                ->map(fn ($combination) => $combination->id)
                ->implode('_');
            $this->addCombinationToBag($combination_string);
        }
    }

    public function addCombinationToBag($combination_string)
    {
        array_push($this->combinationsBag, $combination_string);
    }

    private function checkIfCombinationExists($combination): bool
    {
        sort($combination);
        $stringed_combination = implode('_', $combination);

        return in_array($stringed_combination, $this->combinationsBag);
    }

    public function for(Product $product): self
    {
        $this->product = $product;

        return $this;
    }
}
