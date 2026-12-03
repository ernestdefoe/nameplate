import app from 'flarum/forum/app';
import Icon from 'flarum/common/components/Icon';
import type User from 'flarum/common/models/User';

type Link = { title: string; url: string; icon: string };
type Helpers = { hostOf(url: string | null): string | null; faviconOf(url: string): string | null };

/**
 * FoF Social Profile's own helpers, from Flarum's module registry: its check
 * that a link is http(s), and its favicon address for the provider the admin
 * picked. So Nameplate draws links exactly as FoF does, and keeps up when FoF
 * changes them. Looked up once; null when FoF isn't enabled, or is an older
 * one without these modules (debug mode throws then), which draws no links.
 */
let helperCache: Helpers | null | undefined;
function helpers(): Helpers | null {
  if (helperCache !== undefined) return helperCache;
  if (!('fof-socialprofile' in (flarum.extensions || {}))) return (helperCache = null);
  const get = (name: string): any => {
    try {
      const mod = flarum.reg.get('fof-socialprofile', name);
      return mod && (mod.default || mod);
    } catch (e) {
      return null; // An older FoF Social Profile: no links, the safe fallback.
    }
  };
  const hostOf = get('forum/helpers/extractUriHost');
  const faviconOf = get('forum/helpers/getFaviconUrl');
  return (helperCache = typeof hostOf === 'function' && typeof faviconOf === 'function' ? { hostOf, faviconOf } : null);
}

/**
 * The member's links, read from FoF Social Profile's own `socialButtons`
 * field. FoF leaves that field out of the payload for a reader its
 * permissions don't let see the member's links, so they show here only where
 * FoF itself would show them. Read raw, not through FoF's model method, so
 * Nameplate never depends on the order the two load in. Only http(s) links
 * are kept: FoF's server-side check lets `javascript://…` through.
 */
function links(user: User, h: Helpers): Link[] {
  const raw = user.attribute<string | null | undefined>('socialButtons');
  if (!raw || user.attribute('canViewSocialProfile') === false) return [];

  let list: unknown;
  try {
    list = JSON.parse(raw);
  } catch (e) {
    return []; // A malformed value written by something else: show no links rather than break the post.
  }
  if (!Array.isArray(list)) return [];

  return list.filter(
    (b): b is Link => !!b && typeof b.title === 'string' && typeof b.icon === 'string' && !!b.title && !!b.icon && !!h.hostOf(b.url)
  );
}

function icon(link: Link, h: Helpers) {
  if (link.icon === 'favicon' || link.icon === 'favicon-grey') {
    // FoF's own switch: with outside favicons off it shows a globe, and so does Nameplate.
    const src = app.forum.attribute('fof-socialprofile.allow_external_favicons') ? h.faviconOf(link.url) : null;
    if (src) return <img className="Nameplate-socialFavicon" src={src} alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" />;
    return <Icon name="fas fa-globe" />;
  }
  return <Icon name={link.icon} />;
}

/** The member's social links as a row of icons, at most as many as the admin allows. */
export default function social(user: User) {
  const h = app.forum.attribute('nameplateSocial') === true ? helpers() : null;
  if (!h) return null;
  const max = Math.max(0, app.forum.attribute<number>('nameplateSocialMax') || 0);
  const list = links(user, h).slice(0, max);
  if (!list.length) return null;

  return (
    <span className="Nameplate-social">
      {list.map((link) => (
        <a
          className={`Nameplate-socialLink${link.icon === 'favicon-grey' ? ' Nameplate-socialLink--grey' : ''}`}
          href={link.url}
          target="_blank"
          rel="me nofollow noopener noreferrer"
          title={link.title}
          aria-label={link.title}
        >
          {icon(link, h)}
        </a>
      ))}
    </span>
  );
}
