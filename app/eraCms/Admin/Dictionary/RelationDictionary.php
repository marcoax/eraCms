<?php

namespace App\eraCms\Admin\Dictionary;

enum RelationDictionary: string
{
    case Article = 'article';
    case Country = 'country';
    case Category = 'category';
    case Company = 'company';
    case Domain = 'domain';
    case Locale = 'locale';
    case Tags = 'tags';
    case Parent = 'parent';
    case Relation = 'relation';
    case Template = 'template';
    case Tree = 'tree';
}
