<?php
/**
 * Central entity registry.
 *
 * Each entity definition drives the database schema, the JSON API (generic CRUD,
 * CSV import/export) and the dynamically generated frontend forms and tables.
 *
 * Field types: text, textarea, url, int, float, percent, date, select.
 * Every periodic entity automatically gets `month` (1-12) and `year` columns
 * plus the managed columns `id` and `created_at`.
 */

function entity_definitions(): array
{
    $channels = ['Blog', 'Social Media', 'Community', 'Email', 'Video', 'Landing Page', 'SEO', 'Documentation', 'Other'];
    $statuses = ['planned', 'ongoing', 'done'];
    $priorities = ['low', 'medium', 'high'];

    return [
        'blog-posts' => [
            'table' => 'blog_posts',
            'label' => 'Blog Posts',
            'singular' => 'Blog Post',
            'icon' => 'file-text',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'publish_date DESC, id DESC',
            'title_field' => 'title',
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'url', 'label' => 'URL', 'type' => 'url'],
                ['name' => 'publish_date', 'label' => 'Publish Date', 'type' => 'date'],
                ['name' => 'views', 'label' => 'Views', 'type' => 'int'],
                ['name' => 'rank', 'label' => 'Rank', 'type' => 'int'],
                ['name' => 'keywords', 'label' => 'Keywords', 'type' => 'text'],
                ['name' => 'ai_overview', 'label' => 'AI Overview', 'type' => 'textarea'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'documentations' => [
            'table' => 'documentations',
            'label' => 'Documentation',
            'singular' => 'Document',
            'icon' => 'book',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'publish_date DESC, id DESC',
            'title_field' => 'title',
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'url', 'label' => 'URL', 'type' => 'url'],
                ['name' => 'publish_date', 'label' => 'Publish Date', 'type' => 'date'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'social-posts' => [
            'table' => 'social_posts',
            'label' => 'Social Media',
            'singular' => 'Social Post',
            'icon' => 'share',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'post_date DESC, id DESC',
            'title_field' => 'title',
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'post_date', 'label' => 'Post Date', 'type' => 'date'],
                ['name' => 'fb_url', 'label' => 'Facebook URL', 'type' => 'url'],
                ['name' => 'linkedin_url', 'label' => 'LinkedIn URL', 'type' => 'url'],
                ['name' => 'twitter_url', 'label' => 'Twitter / X URL', 'type' => 'url'],
                ['name' => 'reach', 'label' => 'Reach', 'type' => 'int'],
                ['name' => 'engagement', 'label' => 'Engagement', 'type' => 'int'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'community-posts' => [
            'table' => 'community_posts',
            'label' => 'Community',
            'singular' => 'Community Post',
            'icon' => 'users',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'post_date DESC, id DESC',
            'title_field' => 'title',
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'post_date', 'label' => 'Post Date', 'type' => 'date'],
                ['name' => 'url', 'label' => 'URL', 'type' => 'url'],
                ['name' => 'platform', 'label' => 'Platform', 'type' => 'text'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'email-campaigns' => [
            'table' => 'email_campaigns',
            'label' => 'Email Campaigns',
            'singular' => 'Email Campaign',
            'icon' => 'mail',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'send_date DESC, id DESC',
            'title_field' => 'campaign_name',
            'fields' => [
                ['name' => 'campaign_name', 'label' => 'Campaign Name', 'type' => 'text', 'required' => true],
                ['name' => 'send_date', 'label' => 'Send Date', 'type' => 'date'],
                ['name' => 'recipients', 'label' => 'Recipients', 'type' => 'int'],
                ['name' => 'open_rate', 'label' => 'Open Rate %', 'type' => 'percent'],
                ['name' => 'click_rate', 'label' => 'Click Rate %', 'type' => 'percent'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'videos' => [
            'table' => 'videos',
            'label' => 'Videos',
            'singular' => 'Video',
            'icon' => 'video',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'publish_date DESC, id DESC',
            'title_field' => 'title',
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'platform', 'label' => 'Platform', 'type' => 'select', 'options' => ['YouTube', 'Facebook', 'LinkedIn', 'Twitter / X', 'Other'], 'default' => 'YouTube'],
                ['name' => 'video_url', 'label' => 'Video URL', 'type' => 'url'],
                ['name' => 'publish_date', 'label' => 'Publish Date', 'type' => 'date'],
                ['name' => 'views', 'label' => 'Views', 'type' => 'int'],
                ['name' => 'watch_time_hours', 'label' => 'Watch Time (hrs)', 'type' => 'float'],
                ['name' => 'likes', 'label' => 'Likes', 'type' => 'int'],
                ['name' => 'comments', 'label' => 'Comments', 'type' => 'int'],
                ['name' => 'shares', 'label' => 'Shares', 'type' => 'int'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'landing-pages' => [
            'table' => 'landing_pages',
            'label' => 'Landing Pages',
            'singular' => 'Landing Page',
            'icon' => 'layout',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'publish_date DESC, id DESC',
            'title_field' => 'title',
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'page_url', 'label' => 'Page URL', 'type' => 'url'],
                ['name' => 'page_type', 'label' => 'Type', 'type' => 'select', 'options' => ['new', 'updated'], 'default' => 'new'],
                ['name' => 'publish_date', 'label' => 'Publish/Update Date', 'type' => 'date'],
                ['name' => 'sessions', 'label' => 'Sessions', 'type' => 'int'],
                ['name' => 'conversions', 'label' => 'Conversions', 'type' => 'int'],
                ['name' => 'conversion_rate', 'label' => 'Conversion Rate %', 'type' => 'percent'],
                ['name' => 'bounce_rate', 'label' => 'Bounce Rate %', 'type' => 'percent'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'seo-reports' => [
            'table' => 'seo_reports',
            'label' => 'SEO Reports',
            'singular' => 'SEO Report',
            'icon' => 'search',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'clicks DESC, id DESC',
            'title_field' => 'query',
            'fields' => [
                ['name' => 'query', 'label' => 'Query / Page', 'type' => 'text', 'required' => true],
                ['name' => 'url', 'label' => 'URL', 'type' => 'url'],
                ['name' => 'clicks', 'label' => 'Clicks', 'type' => 'int'],
                ['name' => 'impressions', 'label' => 'Impressions', 'type' => 'int'],
                ['name' => 'ctr', 'label' => 'CTR %', 'type' => 'percent'],
                ['name' => 'position', 'label' => 'Avg Position', 'type' => 'float'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'other-activities' => [
            'table' => 'other_activities',
            'label' => 'Other Activities',
            'singular' => 'Activity',
            'icon' => 'activity',
            'group' => 'Content',
            'periodic' => true,
            'order_by' => 'activity_date DESC, id DESC',
            'title_field' => 'title',
            'fields' => [
                ['name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => true],
                ['name' => 'activity_type', 'label' => 'Type', 'type' => 'text'],
                ['name' => 'url', 'label' => 'URL', 'type' => 'url'],
                ['name' => 'activity_date', 'label' => 'Date', 'type' => 'date'],
                ['name' => 'metric_label', 'label' => 'Metric Label', 'type' => 'text'],
                ['name' => 'metric_value', 'label' => 'Metric Value', 'type' => 'float'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'tasks' => [
            'table' => 'tasks',
            'label' => 'Planning & Tasks',
            'singular' => 'Task',
            'icon' => 'check-square',
            'group' => 'Planning',
            'periodic' => true,
            'order_by' => 'due_date ASC, id DESC',
            'title_field' => 'title',
            'fields' => [
                ['name' => 'title', 'label' => 'Task', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
                ['name' => 'channel', 'label' => 'Channel', 'type' => 'select', 'options' => $channels, 'default' => 'Other'],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => $statuses, 'default' => 'planned'],
                ['name' => 'priority', 'label' => 'Priority', 'type' => 'select', 'options' => $priorities, 'default' => 'medium'],
                ['name' => 'start_date', 'label' => 'Start Date', 'type' => 'date'],
                ['name' => 'due_date', 'label' => 'Due Date', 'type' => 'date'],
                ['name' => 'progress', 'label' => 'Progress %', 'type' => 'int'],
                ['name' => 'assignee', 'label' => 'Assignee', 'type' => 'text'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],

        'campaigns' => [
            'table' => 'campaigns',
            'label' => 'Campaigns',
            'singular' => 'Campaign',
            'icon' => 'megaphone',
            'group' => 'Planning',
            'periodic' => true,
            'order_by' => 'start_date DESC, id DESC',
            'title_field' => 'name',
            'fields' => [
                ['name' => 'name', 'label' => 'Campaign Name', 'type' => 'text', 'required' => true],
                ['name' => 'channel', 'label' => 'Channel', 'type' => 'select', 'options' => $channels, 'default' => 'Other'],
                ['name' => 'objective', 'label' => 'Objective', 'type' => 'text'],
                ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => $statuses, 'default' => 'planned'],
                ['name' => 'start_date', 'label' => 'Start Date', 'type' => 'date'],
                ['name' => 'end_date', 'label' => 'End Date', 'type' => 'date'],
                ['name' => 'budget', 'label' => 'Budget', 'type' => 'float'],
                ['name' => 'spend', 'label' => 'Spend', 'type' => 'float'],
                ['name' => 'results', 'label' => 'Results', 'type' => 'textarea'],
                ['name' => 'notes', 'label' => 'Notes', 'type' => 'textarea'],
            ],
        ],
    ];
}

/**
 * The monthly overview is a single record per (month, year) holding aggregate
 * channel metrics. Its fields are grouped for the data-entry form.
 */
function monthly_overview_groups(): array
{
    return [
        'Website / Search' => [
            ['name' => 'active_users', 'label' => 'Active Users', 'type' => 'int'],
            ['name' => 'new_users', 'label' => 'New Users', 'type' => 'int'],
            ['name' => 'total_clicks', 'label' => 'Total Clicks', 'type' => 'int'],
            ['name' => 'total_impressions', 'label' => 'Total Impressions', 'type' => 'int'],
            ['name' => 'avg_ctr', 'label' => 'Avg CTR %', 'type' => 'percent'],
            ['name' => 'avg_position', 'label' => 'Avg Position', 'type' => 'float'],
        ],
        'YouTube' => [
            ['name' => 'yt_views', 'label' => 'Views', 'type' => 'int'],
            ['name' => 'yt_watch_time', 'label' => 'Watch Time (hrs)', 'type' => 'float'],
            ['name' => 'yt_subscribers', 'label' => 'Subscribers', 'type' => 'int'],
        ],
        'Community' => [
            ['name' => 'community_prev', 'label' => 'Previous Members', 'type' => 'int'],
            ['name' => 'community_new', 'label' => 'New Members', 'type' => 'int'],
            ['name' => 'community_total', 'label' => 'Total Members', 'type' => 'int'],
        ],
        'LinkedIn' => [
            ['name' => 'li_impressions', 'label' => 'Impressions', 'type' => 'int'],
            ['name' => 'li_reactions', 'label' => 'Reactions', 'type' => 'int'],
            ['name' => 'li_comments', 'label' => 'Comments', 'type' => 'int'],
            ['name' => 'li_reposts', 'label' => 'Reposts', 'type' => 'int'],
            ['name' => 'li_page_views', 'label' => 'Page Views', 'type' => 'int'],
            ['name' => 'li_unique_visitors', 'label' => 'Unique Visitors', 'type' => 'int'],
            ['name' => 'li_button_clicks', 'label' => 'Button Clicks', 'type' => 'int'],
            ['name' => 'li_followers', 'label' => 'Followers', 'type' => 'int'],
            ['name' => 'li_search_appearance', 'label' => 'Search Appearances', 'type' => 'int'],
        ],
        'Facebook' => [
            ['name' => 'fb_visits', 'label' => 'Visits', 'type' => 'int'],
            ['name' => 'fb_views', 'label' => 'Views', 'type' => 'int'],
            ['name' => 'fb_reach', 'label' => 'Reach', 'type' => 'int'],
            ['name' => 'fb_interactions', 'label' => 'Interactions', 'type' => 'int'],
            ['name' => 'fb_link_clicks', 'label' => 'Link Clicks', 'type' => 'int'],
            ['name' => 'fb_follows', 'label' => 'Follows', 'type' => 'int'],
        ],
        'Twitter / X' => [
            ['name' => 'tw_impressions', 'label' => 'Impressions', 'type' => 'int'],
            ['name' => 'tw_engagement_rate', 'label' => 'Engagement Rate %', 'type' => 'percent'],
            ['name' => 'tw_engagements', 'label' => 'Engagements', 'type' => 'int'],
            ['name' => 'tw_profile_visits', 'label' => 'Profile Visits', 'type' => 'int'],
            ['name' => 'tw_replies', 'label' => 'Replies', 'type' => 'int'],
            ['name' => 'tw_likes', 'label' => 'Likes', 'type' => 'int'],
            ['name' => 'tw_reposts', 'label' => 'Reposts', 'type' => 'int'],
            ['name' => 'tw_bookmarks', 'label' => 'Bookmarks', 'type' => 'int'],
            ['name' => 'tw_shares', 'label' => 'Shares', 'type' => 'int'],
        ],
    ];
}

/** Flatten overview groups into a single field list. */
function monthly_overview_fields(): array
{
    $fields = [];
    foreach (monthly_overview_groups() as $group) {
        foreach ($group as $f) {
            $fields[] = $f;
        }
    }
    return $fields;
}

/** Default appearance settings. */
function default_settings(): array
{
    return [
        'app_title'        => 'Marketing Insights Board',
        'primary_color'    => '#4f46e5',
        'accent_color'     => '#8b5cf6',
        'sidebar_bg'       => '#0f172a',
        'sidebar_text'     => '#cbd5e1',
        'font_family'      => 'Inter',
        'heading_font'     => 'Inter',
        'font_size'        => '15',
        'border_radius'    => '12',
        'theme'            => 'light',
    ];
}
