<?php

namespace App\eraCms\Admin\Middleware;

use App\eraCms\Admin\Dictionary\ListRowAction;

/**
 * Authorizes resending an Order Notification: the section role and the row action the section enables,
 * on a section that is not `read_only` (the resend writes `notified_at`).
 */
class AdminResendNotificationRole extends AdminRole
{
    public function canAccess(): bool
    {
        return $this->isWritable() && parent::canAccess() && $this->canDoAction(ListRowAction::ResendNotification->value);
    }
}
