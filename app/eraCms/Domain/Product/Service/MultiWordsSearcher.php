<?php

namespace App\eraCms\Domain\Product\Service;

trait MultiWordsSearcher
{
    /**
     * @return void
     */
    public function multiWordSearch($builder, string $word, ?string $mode = null)
    {
        $sanitize = $mode == 'fulltext';

        $queryStringHelper = new QueryStringHelper;
        $queryStringHelper->multiWordMapper(word: $word, sanitize: $sanitize);
        if ($queryStringHelper->hasWords()) {
            if ($mode == 'exclude') {
                $builder->whereRaw(" MATCH (title) AGAINST ('".$queryStringHelper->mapForFullTextBooleanModeExclude()."' IN BOOLEAN MODE)");
            } elseif ($mode == 'fulltext') {
                $builder->whereRaw(" MATCH (title) AGAINST ('".$queryStringHelper->mapForFullTextBooleanMode()."' IN BOOLEAN MODE)");
            } else {
                $builder->whereRaw('('.$queryStringHelper->mapForMultiWordLike('products.title').')');
            }
        } elseif ($word) {
            $builder->whereRaw(
                '(products.code like "%'.$word.'%" 
                or products.ean13 like "'.$word.'%"  
                or products.title like "%'.$word.'%")'
            );
        }
    }
}
