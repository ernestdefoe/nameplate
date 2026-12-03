# Nameplate

[![Floxum code review](https://floxum.com/extension/ernestdefoe/nameplate/badge/review)](https://floxum.com/extension/ernestdefoe/nameplate#code-review)

The member's panel beside every post, the way traditional forums have always
shown it: who wrote this, and who they are on this forum.

![A post with the member's panel under the avatar: their groups, post count, likes received, best answers and join date](screenshots/panel.png)

Under each author's avatar:

- **Rank:** their visible groups, as coloured labels. [Ladder](https://github.com/ernestdefoe/ladder)'s post-count ranks are groups, so they show here automatically.
- **Renown rank**, with [Renown](https://github.com/ernestdefoe/renown): their insignia, rank and level (and Prestige emblem) at the top of the panel.
- **Posts** and, if you want it, **discussions**.
- **Likes received**, with [Flarum Likes](https://github.com/flarum/likes).
- **Best answers**, with [FoF Best Answer](https://github.com/FriendsOfFlarum/best-answer), for members who have any.
- **Social links**, with [FoF Social Profile](https://github.com/FriendsOfFlarum/socialprofile): the member's profile links as small icons, to readers FoF's own permissions let see them, up to a number you choose.
- **Join date.**

On a phone there's no side column, so the same details sit in one line beside the author's name, wrapping onto a second line when there's a lot to show:

<img src="screenshots/phone.png" alt="On a phone: the member's groups, post count, likes, best answers and join date in one line beside their name" width="390">

Prefer that compact line everywhere? It's a setting.

## Signatures

Nameplate doesn't add signatures. [FoF Signature](https://github.com/FriendsOfFlarum/signature) does that well. When it's installed, Nameplate adds two things it doesn't have:

- **Show a member's signature once per discussion.** Their first post on the page keeps it, and their later replies don't repeat it. (An admin setting.)
- **Hide signatures.** A switch for each member, under **Settings → Reading**, to stop seeing other people's signatures.

## Settings

Admin → Nameplate:

![Nameplate's settings](screenshots/settings.png)

- **Layout:** a panel under the avatar (a line on phones), or one line under the name everywhere
- **Show:** rank, Renown rank, post count, discussion count, likes received, best answers, join date and social links, each on or off
- **Most social links to show:** 5 unless you change it (1 to 20)
- **Signatures:** once per discussion

It uses your theme's own colours, so it fits the default theme, Bespoke and others without styling.

## Good to know

- **No extra load per post.** Post counts, join dates and groups already arrive with every post. Likes received is the one figure that needs counting, so it's cached for each member and refreshed whenever one of their posts is liked or unliked.
- **Optional extensions stay optional.** Likes, best answers, signatures, social links and Renown only appear when those extensions are installed; nothing breaks without them.

## Installation

```bash
composer require ernestdefoe/nameplate
php flarum cache:clear
```

Then enable **Nameplate** in the admin panel.

## Updating

```bash
composer update ernestdefoe/nameplate
php flarum cache:clear
```

## Support

- **Support forum:** [Nameplate on ernestdefoe.online](https://ernestdefoe.online/d/111)
- **Bug reports:** [GitHub issues](https://github.com/ernestdefoe/nameplate/issues)

## Licence

MIT.
