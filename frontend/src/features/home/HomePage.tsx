import { useEffect } from 'react'
import { HomeNavbar } from './components/HomeNavbar'
import { HomeHero } from './components/HomeHero'
import { HomeAdventureSteps } from './components/HomeAdventureSteps'
import { HomeFeatures } from './components/HomeFeatures'
import { HomeAboutCta } from './components/HomeAboutCta'
import './home.css'

export const HomePage = () => {
  useEffect(() => {
    const targets = Array.from(document.querySelectorAll<HTMLElement>('.ql-reveal'))
    if (targets.length === 0) return

    if (typeof IntersectionObserver === 'undefined') {
      targets.forEach((el) => el.classList.add('ql-visible'))
      return
    }

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('ql-visible')
            observer.unobserve(entry.target)
          }
        })
      },
      { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
    )

    targets.forEach((el) => observer.observe(el))
    return () => observer.disconnect()
  }, [])

  return (
    <div className="home-page student-shell ql-app-bg min-h-screen text-slate-100 selection:bg-[#22D3EE] selection:text-[#060918] overflow-x-hidden">
      <HomeNavbar />
      <main>
        <HomeHero />
        <HomeAdventureSteps />
        <HomeFeatures />
        <HomeAboutCta />
      </main>
    </div>
  )
}
