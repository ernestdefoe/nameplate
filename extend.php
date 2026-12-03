<?php

use ErnestDefoe\Nameplate\Api\UserFields;
use ErnestDefoe\Nameplate\Likes\ForgetOnLike;
use Flarum\Api\Resource\UserResource;
use Flarum\Extend;

$extenders = [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js'),

    new Extend\Locales(__DIR__.'/locale'),

    // A member's own choice: hide everyone's signatures (FoF Signature's) on
    // the posts they read.
    (new Extend\User())
        ->registerPreference('nameplateHideSignatures', 'boolval', false),

    (new Extend\Settings())
        ->default('ernestdefoe-nameplate.layout', 'side')
        ->default('ernestdefoe-nameplate.show_rank', true)
        ->default('ernestdefoe-nameplate.show_renown', true)
        ->default('ernestdefoe-nameplate.show_posts', true)
        ->default('ernestdefoe-nameplate.show_discussions', false)
        ->default('ernestdefoe-nameplate.show_joined', true)
        ->default('ernestdefoe-nameplate.show_best_answers', true)
        ->default('ernestdefoe-nameplate.show_likes', true)
        ->default('ernestdefoe-nameplate.signature_once', false)
        ->default('ernestdefoe-nameplate.show_social', true)
        ->default('ernestdefoe-nameplate.social_max', 5)
        ->serializeToForum('nameplateLayout', 'ernestdefoe-nameplate.layout')
        ->serializeToForum('nameplateRank', 'ernestdefoe-nameplate.show_rank', 'boolval')
        ->serializeToForum('nameplateRenown', 'ernestdefoe-nameplate.show_renown', 'boolval')
        ->serializeToForum('nameplatePosts', 'ernestdefoe-nameplate.show_posts', 'boolval')
        ->serializeToForum('nameplateDiscussions', 'ernestdefoe-nameplate.show_discussions', 'boolval')
        ->serializeToForum('nameplateJoined', 'ernestdefoe-nameplate.show_joined', 'boolval')
        ->serializeToForum('nameplateBestAnswers', 'ernestdefoe-nameplate.show_best_answers', 'boolval')
        ->serializeToForum('nameplateLikes', 'ernestdefoe-nameplate.show_likes', 'boolval')
        ->serializeToForum('nameplateSignatureOnce', 'ernestdefoe-nameplate.signature_once', 'boolval'),
];

/*
 * Likes received — only where flarum/likes is ENABLED.
 *
 * 🚨 Not merely installed: it ships with Flarum, so its classes load on forums
 * that have it switched off, and on one that never enabled it there is no
 * post_likes table — counting from it failed every response with a member in
 * it.
 */
$extenders[] = (new Extend\Conditional())
    ->whenExtensionEnabled('flarum-likes', fn () => [
        (new Extend\ServiceProvider())
            ->register(\ErnestDefoe\Nameplate\NameplateServiceProvider::class),

        (new Extend\ApiResource(UserResource::class))
            ->fields(UserFields::class),

        (new Extend\Event())
            ->listen(\Flarum\Likes\Event\PostWasLiked::class, ForgetOnLike::class)
            ->listen(\Flarum\Likes\Event\PostWasUnliked::class, ForgetOnLike::class),
    ]);

/*
 * FoF Social Profile's links: only where that extension is enabled. Its own
 * `socialButtons` user field (a column, shown by its own permission rules)
 * already rides along with every post author, so Nameplate adds no field and
 * no query, only the two settings the panel reads.
 */
$extenders[] = (new Extend\Conditional())
    ->whenExtensionEnabled('fof-socialprofile', fn () => [
        (new Extend\Settings())
            ->serializeToForum('nameplateSocial', 'ernestdefoe-nameplate.show_social', 'boolval')
            // Kept between 1 and 20 whatever is stored, so a stray value can't fill the panel.
            ->serializeToForum('nameplateSocialMax', 'ernestdefoe-nameplate.social_max', fn ($max) => max(1, min(20, (int) $max))),
    ]);

return $extenders;
