import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import {
  DEFAULT_FIELD,
  FIELDS,
  PREFIXED_FIELDS,
  fieldParam,
  isField,
  switchTargetPage,
  withField,
} from '../fields'

describe('portfolio fields', () => {
  it('match the backend Field enum', () => {
    const enumFile = readFileSync(
      new URL('../../../../backend/app/Enums/Field.php', import.meta.url),
      'utf8',
    )
    const backend = [...enumFile.matchAll(/case \w+ = '([a-z]+)';/g)].map((match) => match[1])

    expect(FIELDS.map((field) => field.key)).toEqual(backend)
  })

  it('puts every field except Developer under a URL prefix', () => {
    expect(DEFAULT_FIELD).toBe('developer')
    expect(PREFIXED_FIELDS).toEqual(['network', 'security', 'iot'])
    expect(fieldParam('developer')).toBe('')
    expect(fieldParam('network')).toBe('network')
    expect(isField('iot')).toBe(true)
    expect(isField('marketing')).toBe(false)
  })

  it('leaves Developer out of API paths so they stay as before', () => {
    expect(withField('/projects', 'developer')).toBe('/projects')
    expect(withField('/projects', undefined)).toBe('/projects')
    expect(withField('/projects', 'network')).toBe('/projects?field=network')
    expect(withField('/projects', 'developer', { drafts: 1 })).toBe('/projects?drafts=1')
    expect(withField('/projects', 'iot', { drafts: 1 })).toBe('/projects?drafts=1&field=iot')
  })

  it('switches to the same kind of page in the other field', () => {
    expect(switchTargetPage('resume')).toBe('resume')
    expect(switchTargetPage('projects')).toBe('projects')
    expect(switchTargetPage('project-detail')).toBe('projects') // a project is in one field only
    expect(switchTargetPage('not-found')).toBe('profile')
    expect(switchTargetPage(undefined)).toBe('profile')
  })
})
