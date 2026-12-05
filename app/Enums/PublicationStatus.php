<?php

namespace App\Enums;

/**
 * Publication lifecycle of ONE language version of a piece of content.
 *
 * Each translation is reviewed and published independently; only
 * "published" translations are ever shown on the public website.
 */
enum PublicationStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Published = 'published';
    case Archived = 'archived';
}
