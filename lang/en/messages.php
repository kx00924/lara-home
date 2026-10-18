<?php

/*
 * Every notification the application sends from PHP: flash messages (success,
 * error, warning, info) and error-page texts. Edit wording here, not in the
 * controllers. Placeholders such as :count are filled in by the code.
 */
return [
    'admin' => [
        'design_created' => 'Design created.',
        'design_saved' => 'Design saved.',
        'design_deleted' => 'Design deleted.',
        'design_toggled' => ':field updated.',
        'fields' => ['published' => 'Published', 'featured' => 'Featured', 'active' => 'Active'],
        'design_has_paid_orders' => 'This design has :count paid order(s). Unpublish it instead, or delete with force.',
        'trending_recomputed' => 'Trending scores recomputed.',
        'panoramas_not_two_to_one' => ':count image(s) marked 360° are not in the 2:1 format 360° cameras produce, so they are left out of the 360° tour and shown as normal photos: :names. Upload equirectangular images to use the tour.',

        'style_created' => 'Style created.',
        'style_saved' => 'Style saved.',
        'style_deleted' => 'Style deleted.',
        'style_has_designs' => 'This style still has designs. Move them first.',
        'room_created' => 'Room type created.',
        'room_saved' => 'Room type saved.',
        'room_deleted' => 'Room type deleted.',
        'room_has_designs' => 'This room type still has designs. Move them first.',
        'floor_plan_created' => 'Floor plan created.',
        'floor_plan_saved' => 'Floor plan saved.',
        'floor_plan_deleted' => 'Floor plan deleted.',
        'floor_plan_has_designs' => 'This floor plan still has designs. Move them first.',
        'label_created' => 'Label created.',
        'label_saved' => 'Label saved.',
        'label_deleted' => 'Label deleted.',
        'label_has_designs' => 'This label is still used by designs. Remove it from them first.',

        'media_created' => 'Item created.',
        'media_saved' => 'Item saved.',
        'media_deleted' => 'Item deleted.',
        'media_category_created' => 'Category created.',
        'media_category_saved' => 'Category saved.',
        'media_category_deleted' => 'Category deleted.',
        'media_category_has_items' => 'This category still has items. Move them first.',
        'order_marked' => 'Order marked :status.',
        'order_deleted' => 'Order deleted.',
        'customer_updated' => 'Customer updated.',
        'customer_deleted' => 'Customer deleted.',
        'own_account_change' => 'You cannot change your own role or status.',
        'own_account_delete' => 'You cannot delete yourself.',

        // Bulk actions: ":count :items :action." e.g. "3 design(s) published."
        'bulk_done' => ':count :items :action.',
        'bulk_orders' => ':count order(s) marked :status.',
        'bulk_designs_kept' => ' :count with paid orders were kept; unpublish those instead.',
        'bulk_taxonomy_kept' => ' :count still have designs and were kept.',
        'bulk_self_skipped' => ' Your own account was skipped.',
        'nouns' => ['designs' => 'design(s)', 'styles' => 'style(s)', 'rooms' => 'room type(s)', 'floor_plans' => 'floor plan(s)', 'labels' => 'label(s)', 'media' => 'item(s)', 'orders' => 'order(s)', 'requests' => 'custom order(s)', 'accounts' => 'account(s)'],
        'actions' => [
            'publish' => 'published', 'unpublish' => 'unpublished', 'feature' => 'featured', 'unfeature' => 'unfeatured',
            'delete' => 'deleted', 'activate' => 'activated', 'deactivate' => 'deactivated',
            'make_customer' => 'set to customer', 'make_admin' => 'set to admin',
        ],

        'theme_activated' => ':theme is now the live theme for all visitors.',
        'settings_saved' => 'Settings saved. The site updates immediately.',
        'admin_only' => 'Admin access only.',
    ],

    'crop' => [
        'no_gd' => 'This image could not be cropped in the browser, and the server has no GD image extension. Upload the image to this site first, then crop it.',
        'unreadable' => 'The image could not be read. Only images on this site or public URLs can be cropped.',
        'not_an_image' => 'This file is not an image that can be cropped.',
        'failed' => 'The image could not be cropped.',
    ],

    'download' => [
        'locked' => 'Unlock this design to download its images.',
        'no_zip_extension' => 'Downloads need the PHP "zip" extension, which is not installed on this server.',
        'no_temp_file' => 'Could not create a temporary file for the zip.',
        'zip_failed' => 'Could not create the zip file.',
        'no_files' => 'None of this design\'s image files were found on the server. Check that the files exist under public/ or storage/app/public and that "php artisan storage:link" has been run.',
    ],

    'requests' => [
        'created' => 'Your order #:number has been sent. We will get back to you at :contact.',
        'updated' => 'Order updated.',
        'deleted' => 'Order deleted.',
        'file_deleted' => 'File removed.',
        'marked' => 'marked :status',
        'group_created' => 'Field created.',
        'group_saved' => 'Field saved.',
        'group_deleted' => 'Field deleted.',
        'option_created' => 'Option added.',
        'option_saved' => 'Option saved.',
        'option_deleted' => 'Option deleted.',
    ],
    'checkout' => ['demo_disabled' => 'Demo payments are disabled when Stripe is configured.'],
    'media' => [
        'locked' => 'Unlock this item to open the file.',
        'missing_file' => 'The file for this item has not been uploaded yet.',
    ],
    'auth' => ['deactivated' => 'This account has been deactivated.'],
    'newsletter' => ['subscribed' => 'Thank you. You are on the list.'],
];
