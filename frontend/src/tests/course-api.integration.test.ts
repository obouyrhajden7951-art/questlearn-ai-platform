import assert from 'node:assert/strict'
import { AxiosError, type AxiosAdapter } from 'axios'
import { apiClient } from '../services/api'
import { storageService } from '../services/storage.service'
import { courseApi, courseApiErrorMessage } from '../features/admin/courses/services/courseApi'

const course = { idCours: 41, titreCours: 'Cours API', descriptionCours: 'Description', statutCours: 'BROUILLON', dateCreationCours: '2026-12-09', nombreChapitres: 0 }
const chapter = { idChapitre: 51, idCours: 41, titreChapitre: 'Chapitre', descriptionChapitre: null, ordreChapitre: 1, nombreLecons: 0 }
const lesson = { idLecon: 61, idChapitre: 51, titreLecon: 'Leçon', contenuLecon: 'Contenu', ordreLecon: 1 }

async function main() {
  const requests: Array<{url:string;method:string;data:any;auth:string|undefined}> = []
  storageService.setToken('test-token')
  const previousAdapter = apiClient.defaults.adapter
  const previousWindow = (globalThis as any).window
  ;(globalThis as any).window = { location: { pathname: '/admin/courses', href: '' } }
  apiClient.defaults.adapter = (async (config) => {
    const url = String(config.url); const method = (config.method ?? 'get').toUpperCase()
    requests.push({ url, method, data: config.data, auth: config.headers?.Authorization as string|undefined })
    const failCode = url.match(/\/controlled-error\/(\d+)/)?.[1]
    const status = failCode ? Number(failCode) : 200
    const body = status === 422 ? { message:'Validation failed', errors:{ titreCours:['Titre requis'] } } : { message:'Server error' }
    const response = { data: body, status, statusText: '', headers: {}, config }
    if (status >= 400) throw new AxiosError(`HTTP ${status}`, AxiosError.ERR_BAD_REQUEST, config, undefined, response as any)
    let data: any = {}
    if (url.endsWith('/admin/cours') && method === 'GET') data = { data:[course], meta:{last_page:1} }
    else if (url.endsWith('/admin/cours') && method === 'POST') data = { cours:course }
    else if (url.endsWith('/admin/cours/41') && method === 'GET') data = { cours:course }
    else if (url.endsWith('/admin/cours/41') && method === 'PUT') data = { cours:course }
    else if (url.endsWith('/admin/cours/41/publier')) data = { cours:{...course,statutCours:'PUBLIE'} }
    else if (url.endsWith('/admin/cours/41/chapitres') && method === 'GET') data = { chapitres:[] }
    else if (url.endsWith('/admin/cours/41/chapitres') && method === 'POST') data = { chapitre:chapter }
    else if (url.endsWith('/admin/chapitres/51/lecons') && method === 'GET') data = { lecons:[] }
    else if (url.endsWith('/admin/chapitres/51/lecons') && method === 'POST') data = { lecon:lesson }
    else if (url.endsWith('/admin/lecons/61/ressources') && method === 'POST') data = { ressource:{idRessource:71,idLecon:61,titreRessource:'Fichier',typeRessource:'PDF'} }
    return { data, status:200, statusText:'OK', headers:{}, config }
  }) as AxiosAdapter

  let checks = 0
  const check = (condition: unknown, label: string) => { assert.ok(condition, label); checks += 1 }
  try {
    check((await courseApi.listCourses())[0]?.idCours === 41, 'liste API mappée')
    check((await courseApi.createCourse({titreCours:'Cours API',descriptionCours:'Description'})).idCours === 41, 'création')
    check((await courseApi.updateCourse(41,{titreCours:'Cours modifié'})).titreCours === 'Cours API', 'modification')
    check((await courseApi.getCourse(41))?.titreCours === 'Cours API', 'détail')
    check((await courseApi.createChapter(41,{titreChapitre:'Chapitre',descriptionChapitre:''})).idChapitre === 51, 'création chapitre et calcul ordre')
    check((await courseApi.createLesson(51,{titreLecon:'Leçon',contenuLecon:'Contenu'})).idLecon === 61, 'création leçon et calcul ordre')
    const file = new Blob(['synthetic'],{type:'application/pdf'}) as File
    check((await courseApi.uploadResource(61,{titreRessource:'Fichier',typeRessource:'PDF',fichier:file})).idRessource === 71, 'upload multipart ressource')
    check((await courseApi.publishCourse(41)).statutCours === 'PUBLIE', 'publication')
    check(requests.every((request)=>request.auth==='Bearer test-token'), 'Bearer injecté par le client partagé')
    for (const code of [401,403,404,422,500]) {
      try { await apiClient.get(`/controlled-error/${code}`); assert.fail(`HTTP ${code} attendu`) }
      catch (error) { check(courseApiErrorMessage(error).length > 0 && (error as AxiosError).response?.status === code, `gestion HTTP ${code}`) }
    }
    apiClient.defaults.adapter = (async()=>{ throw new AxiosError('network', AxiosError.ERR_NETWORK) }) as AxiosAdapter
    try { await courseApi.listCourses(); assert.fail('erreur réseau attendue') }
    catch (error) { check(courseApiErrorMessage(error).includes('inaccessible'), 'gestion réseau') }
    console.log(`API cours : ${checks} contrôles réussis (adapter HTTP contrôlé; aucun appel au serveur Laravel réel).`)
  } finally {
    apiClient.defaults.adapter = previousAdapter
    storageService.clearAll()
    if (previousWindow === undefined) delete (globalThis as any).window
    else (globalThis as any).window = previousWindow
  }
}

void main()
