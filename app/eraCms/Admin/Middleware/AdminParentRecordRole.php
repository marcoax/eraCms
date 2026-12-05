<?php

namespace App\eraCms\Admin\Middleware;

/**
 * Guards the JSON endpoints of a child record managed from its parent's page — an
 * Attached Media from its host record; a variant, a Price Rule or the attribute
 * groups from its product. The child is authorized like writing the parent: the
 * `{section}` route parameter (or route default) names the parent's section; an
 * unknown section is a 404, a section the admin user may not edit a 403.
 */
class AdminParentRecordRole extends AdminJsonStoreRole {}
