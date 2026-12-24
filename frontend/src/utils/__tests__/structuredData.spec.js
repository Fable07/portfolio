import { describe, expect, it } from 'vitest'
import { buildStructuredData } from '../structuredData'

const ORIGIN = 'https://site.test'

const profile = (overrides = {}) => ({
  name: 'Jefferson S. Caragay',
  location: '',
  roles: ['Network Engineer', 'Technician'],
  about: ['', 'I set up office networks.'],
  avatarUrl: '/profile.jpg',
  skillGroups: [
    { title: 'Routing', skills: [{ name: 'OSPF' }, { name: 'BGP' }] },
    { title: 'Tools', skills: [{ name: 'Wireshark' }, { name: 'OSPF' }] },
  ],
  socialLinks: [
    { label: 'GitHub', href: 'https://github.com/someone' },
    { label: 'Email', href: 'mailto:me@example.com' },
  ],
  ...overrides,
})

const nodes = (data) => Object.fromEntries(data['@graph'].map((node) => [node['@type'], node]))

describe('buildStructuredData', () => {
  it('describes the person with this field’s role, skills and web profiles', () => {
    const { Person } = nodes(buildStructuredData(profile(), 'network', ORIGIN))

    expect(Person).toEqual({
      '@type': 'Person',
      '@id': `${ORIGIN}/#person`, // same id as index.html, so the two merge
      name: 'Jefferson S. Caragay',
      url: `${ORIGIN}/`,
      jobTitle: 'Network Engineer',
      image: `${ORIGIN}/profile.jpg`,
      knowsAbout: ['OSPF', 'BGP', 'Wireshark'],
      sameAs: ['https://github.com/someone'],
    })
  })

  it('offers the field’s service, provided by the person, at the field’s home page', () => {
    const { Service } = nodes(buildStructuredData(profile(), 'network', ORIGIN))

    expect(Service).toMatchObject({
      '@id': `${ORIGIN}/network#service`,
      serviceType: 'Networking',
      url: `${ORIGIN}/network`,
      description: 'I set up office networks.',
      provider: { '@id': `${ORIGIN}/#person` },
    })
    expect(Service).not.toHaveProperty('areaServed') // Location is empty
  })

  it('uses Location as the area served once it is filled in', () => {
    const data = buildStructuredData(
      profile({ location: 'Bataan, Philippines' }),
      'developer',
      ORIGIN,
    )
    const { Person, Service } = nodes(data)

    expect(Service.url).toBe(`${ORIGIN}/`)
    expect(Service.areaServed).toEqual({ '@type': 'Place', name: 'Bataan, Philippines' })
    expect(Person.homeLocation).toEqual({ '@type': 'Place', name: 'Bataan, Philippines' })
  })

  it('leaves out what the profile doesn’t say', () => {
    const { Person, Service } = nodes(
      buildStructuredData(
        profile({ roles: [''], about: [], skillGroups: [], socialLinks: [], avatarUrl: '' }),
        'iot',
        ORIGIN,
      ),
    )

    expect(Object.keys(Person)).toEqual(['@type', '@id', 'name', 'url'])
    expect(Service).not.toHaveProperty('description')
  })

  it('keeps an uploaded photo’s full address', () => {
    const { Person } = nodes(
      buildStructuredData(
        profile({ avatarUrl: 'https://res.cloudinary.com/x/me.jpg' }),
        'developer',
        ORIGIN,
      ),
    )
    expect(Person.image).toBe('https://res.cloudinary.com/x/me.jpg')
  })
})
