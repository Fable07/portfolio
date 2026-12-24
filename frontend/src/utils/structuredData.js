import { DEFAULT_FIELD, fieldInfo } from '@/config/fields'

/**
 * Structured data (schema.org JSON-LD) for a field's home page — docs/SEO-PLAN.md, item D.
 *
 * Tells search engines who the site is about and what services each field offers:
 *   Person   name, job title (this field's first role), photo, skills (knowsAbout), profiles (sameAs)
 *   Service  the field's service (e.g. "Networking"), provided by the Person, in the area
 *            served = the shared Location (left out while Location is empty)
 *
 * The Person uses the same @id as the static block in index.html, so search engines merge
 * the two into one person. index.html keeps the facts that hold on every page (name, photo,
 * profiles); this adds the ones that depend on the field.
 *
 * @param {object} profile  display-ready profile (useProfileStore().profile)
 * @param {string} field    'developer' | 'network' | …
 * @param {string} origin   site origin, e.g. https://jscaragay-portfolio.vercel.app
 */
export function buildStructuredData(profile, field, origin) {
  const home = field === DEFAULT_FIELD ? `${origin}/` : `${origin}/${field}`
  const person = `${origin}/#person`
  const role = profile.roles?.find((value) => value?.trim())
  const location = profile.location?.trim()
  const skills = [
    ...new Set(profile.skillGroups?.flatMap((group) => group.skills.map((skill) => skill.name))),
  ].filter(Boolean)
  const profiles = (profile.socialLinks ?? [])
    .map((link) => link.href)
    .filter((href) => /^https?:\/\//i.test(href)) // not mailto:
  const summary = profile.about?.find((value) => value?.trim())

  return {
    '@context': 'https://schema.org',
    '@graph': [
      compact({
        '@type': 'Person',
        '@id': person,
        name: profile.name,
        url: `${origin}/`,
        jobTitle: role,
        image: absolute(profile.avatarUrl, origin),
        knowsAbout: skills.length ? skills.slice(0, 40) : undefined,
        homeLocation: location ? { '@type': 'Place', name: location } : undefined,
        sameAs: profiles.length ? profiles : undefined,
      }),
      compact({
        '@type': 'Service',
        '@id': `${home}#service`,
        name: `${fieldInfo(field).description} — ${profile.name}`,
        serviceType: fieldInfo(field).description,
        description: summary,
        url: home,
        provider: { '@id': person },
        areaServed: location ? { '@type': 'Place', name: location } : undefined,
      }),
    ],
  }
}

/** Drop empty values so the JSON-LD only states what the profile actually says. */
function compact(node) {
  return Object.fromEntries(
    Object.entries(node).filter(([, value]) => value !== undefined && value !== ''),
  )
}

function absolute(url, origin) {
  if (!url) return undefined
  return /^https?:\/\//i.test(url) ? url : `${origin}${url.startsWith('/') ? '' : '/'}${url}`
}
