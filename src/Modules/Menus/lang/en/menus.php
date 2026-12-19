<?php

return [
    'page_title' => 'Menu Management',
    'heading' => 'Menu Management',
    'subtitle' => 'Create and manage header, footer, and custom navigation menus for the frontend',
    'create_title' => 'Create Menu',
    'create_subtitle' => 'Define basic menu details; after creation, you will be redirected to the menu builder.',
    'edit_title' => 'Menu Settings',
    'edit_subtitle' => 'Update menu name, unique slug, and placement location',
    'builder_title' => 'Menu Builder',
    'builder_subtitle' => 'Add links and organize them into a nested tree using drag & drop.',
    'back_to_list' => 'Back to Menus',

    'tabs' => [
        'builder' => 'Menu Builder',
        'builder_desc' => 'Manage & nest menu items',
        'settings' => 'Menu Settings',
        'settings_desc' => 'Name, slug & status',
    ],

    'sections' => [
        'basic' => 'Menu Information',
        'add_item' => 'Add Link to Menu',
        'tree' => 'Nested Menu Structure',
        'frontend_usage' => 'Frontend Usage',
    ],

    'fields' => [
        'name' => 'Menu Name',
        'slug' => 'Unique Slug',
        'location' => 'Location',
        'description' => 'Description',
        'items_count' => 'Items',
        'is_active' => 'Status',
        'created_at' => 'Created At',
    ],

    'placeholders' => [
        'name' => 'e.g. Main Header Menu',
        'slug' => 'e.g. header-main',
        'location' => 'Select location (optional)...',
        'description' => 'Short note about where this menu is used...',
    ],

    'hints' => [
        'slug' => 'Lowercase letters, numbers, and hyphens only. Used to render this menu on the frontend.',
        'icon' => 'Bootstrap Icon class such as bi-house (optional)',
        'url' => 'Internal path like /about or full URL like https://example.com',
        'future_sources' => 'In future phases, additional sources (pages, categories, etc.) can be plugged in alongside custom links.',
    ],

    'locations' => [
        'header' => 'Header Menu',
        'footer' => 'Footer Menu',
        'sidebar' => 'Sidebar Menu',
        'mobile' => 'Mobile Menu',
        'custom' => 'Custom Menu',
    ],

    'item_types' => [
        'link' => 'Custom Link',
    ],

    'item_fields' => [
        'type' => 'Item Type',
        'title' => 'Link Title',
        'url' => 'URL',
        'target' => 'Open In',
        'icon' => 'Icon (Bootstrap Icon)',
        'css_class' => 'Custom CSS Class',
        'parent' => 'Parent Item',
        'is_active' => 'Active on frontend',
    ],

    'targets' => [
        '_self' => 'Same Tab (_self)',
        '_blank' => 'New Tab (_blank)',
    ],

    'status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
    ],

    'filters' => [
        'location' => 'All Locations',
        'status' => 'All Statuses',
    ],

    'actions' => [
        'create' => 'New Menu',
        'builder' => 'Menu Builder',
        'add_item' => 'Add to Menu',
        'edit_item' => 'Edit Menu Item',
        'save_item' => 'Save Item Changes',
        'cancel' => 'Cancel',
        'save' => 'Create Menu',
        'update' => 'Update Settings',
        'copy_snippet' => 'Copy Snippet',
    ],

    'empty_tree_title' => 'This menu has no items yet',
    'empty_tree_subtitle' => 'Add your first link using the form beside this panel, then drag & drop items to create nested submenus.',

    'confirm_delete' => 'Are you sure you want to delete menu ":name" and all of its items?',
    'confirm_delete_item' => 'Are you sure you want to delete item ":title" and any nested children?',

    'messages' => [
        'created' => 'Menu created successfully. You can now build its items.',
        'updated' => 'Menu settings updated successfully.',
        'deleted' => 'Menu deleted successfully.',
        'bulk_deleted' => ':count menu(s) deleted successfully.',
        'item_created' => 'Menu item added successfully.',
        'item_updated' => 'Menu item updated successfully.',
        'item_deleted' => 'Menu item deleted successfully.',
        'reordered' => 'Menu tree structure saved successfully.',
        'snippet_copied' => 'Frontend snippet copied to clipboard.',
        'request_error' => 'Something went wrong while processing your request.',
    ],
];
