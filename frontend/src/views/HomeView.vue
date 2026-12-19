<template>
  <div class="servio-site min-h-[100dvh] flex flex-col bg-[var(--color-bg)] text-[var(--color-ink)]">
    <HomeHeader
      :section-links="sectionLinks"
      :active-section="activeSection"
    />

    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
      <HomeHero />
      <HomeWorkflowSection />
      <HomeRolesSection />
      <HomeFaqSection />
    </main>

    <HomeFooter :section-links="sectionLinks" />
  </div>
</template>

<script setup lang="ts">
import '@/styles/publicSite.css'
import { useActiveSection, useScrollReveal } from '@/composables/useScrollReveal'
import HomeHeader, { type HomeSectionLink } from '@/components/home/HomeHeader.vue'
import HomeHero from '@/components/home/HomeHero.vue'
import HomeWorkflowSection from '@/components/home/HomeWorkflowSection.vue'
import HomeRolesSection from '@/components/home/HomeRolesSection.vue'
import HomeFaqSection from '@/components/home/HomeFaqSection.vue'
import HomeFooter from '@/components/home/HomeFooter.vue'

const sectionLinks: HomeSectionLink[] = [
  { href: '#functions', label: 'How It Works' },
  { href: '#capabilities', label: 'Capabilities' },
  { href: '#roles', label: 'Staff Guide' },
  { href: '#guide', label: 'Questions' },
]

useScrollReveal('.servio-site')
const { activeSection } = useActiveSection(['functions', 'capabilities', 'roles', 'guide'])
</script>
