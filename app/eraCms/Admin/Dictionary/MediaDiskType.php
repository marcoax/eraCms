<?php

namespace App\eraCms\Admin\Dictionary;

enum MediaDiskType: string
{
    case Image = 'images';
    case Doc = 'docs';
    case Media = 'media';
    case Video = 'video';
    case Users = 'users';

}
