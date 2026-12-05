<script setup>
import { codeSample, stackGroups } from '../data/content'
</script>

<template>
  <section id="stack" class="section stack-section">
    <div class="container">
      <div class="section-head stack-head" data-reveal>
        <div>
          <p class="section-kicker"><span>02</span> The stack</p>
          <h2 class="section-title">Tools are only <em>as good as the thinking.</em></h2>
        </div>
        <p class="section-intro">
          I care less about collecting logos and more about how the pieces fit together: a schema that
          explains itself, an API that behaves, and a front end that does not lie about what it can do.
        </p>
      </div>

      <div class="stack-grid">
        <div class="stack-list">
          <article v-for="group in stackGroups" :key="group.title" class="stack-row" data-reveal>
            <span class="stack-index">{{ group.index }}</span>
            <div class="stack-copy">
              <h3>{{ group.title }}</h3>
              <p>{{ group.caption }}</p>
            </div>
            <ul class="stack-items">
              <li v-for="item in group.items" :key="item">{{ item }}</li>
            </ul>
          </article>
        </div>

        <aside class="code-card" data-reveal>
          <div class="code-card-head">
            <span>app/Models/ResearchItem.php</span>
            <span>PHP</span>
          </div>
          <pre><code>{{ codeSample }}</code></pre>
          <div class="code-card-foot">
            <span class="code-dot"></span>
            One scope. One policy. One place to test.
          </div>
        </aside>
      </div>
    </div>
  </section>
</template>
