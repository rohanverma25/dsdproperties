<?php

namespace App\Support;

use App\Models\BlogPost;
use App\Models\GoogleReview;
use Illuminate\Support\Collection;

/**
 * Which Google reviews show on which page (1 Dec 2026).
 *
 * A review's `tags` hold topics from TOPICS. A review with no tags is a general one
 * (trust, website, quick praise) and shows on every page.
 *
 * Each page asks for an ordered list of topics, most specific first. It gets the
 * reviews tagged with those topics in that order, then the general ones.
 * Reviews tagged only with other topics are left out, so an IT City post shows
 * the IT City review first and never a review about a Wellness City plot.
 */
class ReviewTopics
{
    public const TOPICS = [
        'Property Verification',
        'IT City',
        'Wellness City',
        'Saumitra Vihar',
        'LDA Schemes',
        'Buying Guidance',
    ];

    // Blog post category (blog_posts.tag) → topics, most specific first.
    private const BLOG_TAG_TOPICS = [
        'Legal Advice'          => ['Property Verification', 'Buying Guidance'],
        'Legal Guide'           => ['Property Verification', 'Buying Guidance'],
        'Property Law'          => ['Property Verification', 'Buying Guidance'],
        'Property Verification' => ['Property Verification', 'Buying Guidance'],
        'LDA Scheme Guide'      => ['LDA Schemes', 'Buying Guidance'],
        'LDA Schemes'           => ['LDA Schemes', 'Buying Guidance'],
        'Awas Vikas'            => ['LDA Schemes', 'Buying Guidance'],
        'Buying Tips'           => ['Buying Guidance', 'Property Verification'],
        'Locality Guide'        => ['Buying Guidance', 'LDA Schemes'],
        'Lucknow Guides'        => ['Buying Guidance', 'LDA Schemes'],
    ];

    // Slug words → the one scheme the post is about.
    private const SLUG_TOPICS = [
        'it-city'        => 'IT City',
        'wellness-city'  => 'Wellness City',
        'saumitra-vihar' => 'Saumitra Vihar',
    ];

    public const PAGE_TOPICS = [
        'verification' => ['Property Verification', 'Buying Guidance'],
        'advisory'     => ['Buying Guidance', 'LDA Schemes', 'Property Verification'],
    ];

    public static function forBlog(BlogPost $blog): array
    {
        $topics = [];
        foreach (self::SLUG_TOPICS as $word => $topic) {
            if (str_contains((string) $blog->slug, $word)) {
                $topics[] = $topic;
            }
        }
        if ($topics) {
            $topics[] = 'LDA Schemes';
        }

        return array_values(array_unique(array_merge($topics, self::BLOG_TAG_TOPICS[$blog->tag] ?? [])));
    }

    /** Active reviews for a page: topic matches in topic order, then general reviews. */
    public static function reviews(array $topics): Collection
    {
        $rank = array_flip($topics);
        $general = count($topics);

        return GoogleReview::active()
            ->orderBy('sort_order')
            ->orderByDesc('review_date')
            ->get()
            ->map(function ($review) use ($rank, $general) {
                $tags = $review->tags ?: [];
                if (!$tags) {
                    $review->topic_rank = $general;
                    return $review;
                }
                $hits = array_intersect_key($rank, array_flip($tags));
                $review->topic_rank = $hits ? min($hits) : null;
                return $review;
            })
            ->filter(fn ($review) => $review->topic_rank !== null)
            ->sortBy('topic_rank') // stable: keeps sort_order / date order inside a group
            ->values();
    }
}
