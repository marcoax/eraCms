<?php

namespace App\eraCms\Admin\Dictionary;

/**
 * The per-row actions an admin list section may enable.
 *
 * The section configuration keys its `actions` entry by these values, and each
 * one names the `admin.buttons.*` component that draws the button, so neither
 * side restates the list. Cases are declared in button order; Delete is last so
 * the destructive button always follows edit and edit-modal.
 */
enum ListRowAction: string
{
    case Edit = 'edit';
    case View = 'view';
    case Copy = 'copy';
    case Impersonate = 'impersonate';
    case ResendNotification = 'resend-notification';
    case EditModal = 'edit-modal';
    case CopyModal = 'copy-modal';
    case Delete = 'delete';
}
