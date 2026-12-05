<?php

namespace App\eraCms\Admin\Providers;

use App\View\Composers\Admin\BlocksComposer;
use App\View\Composers\Admin\EditFormComposer;
use App\View\Composers\Admin\EditSidebarRelationItemComposer;
use App\View\Composers\Admin\FileManagerComposer;
use App\View\Composers\Admin\MediaUploadComposer;
use App\View\Composers\Admin\SideBarActionComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AdminViewServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('admin.common.edit-form', EditFormComposer::class);
        View::composer('admin.common.side_bar_action', SideBarActionComposer::class);
        View::composer('admin.common.edit-sidebar-relation-item', EditSidebarRelationItemComposer::class);
        View::composer('admin.helper.blocks', BlocksComposer::class);
        View::composer('admin.helper.filemanager', FileManagerComposer::class);
        View::composer('admin.helper.form_media_upload', MediaUploadComposer::class);
    }
}
