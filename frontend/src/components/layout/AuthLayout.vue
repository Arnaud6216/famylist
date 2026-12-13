<template>
  <div class="auth-page">
    <div class="auth-container">
      <!-- Colonne Gauche : Présentation & Proposition de valeur Famylist -->
      <aside class="auth-intro">
        <header class="auth-intro__header">
          <div class="auth-intro__brand">
            <router-link to="/" class="auth-intro__brand-link">
              <img :src="'/famylist-logo.svg'" alt="Famylist" class="auth-intro__logo" />
              <span class="auth-intro__brand-name">Famy<span class="auth-intro__brand-accent">list</span></span>
            </router-link>
          </div>

          <h1 class="auth-intro__title">
            Offrez le bon cadeau.<br />
            <span>Gardez la surprise.</span>
          </h1>

          <p class="auth-intro__desc">
            FamyList permet à chacun de partager ses envies et à ses proches de réserver en toute complicité.
          </p>
        </header>

        <div class="auth-features">
          <div class="auth-feature">
            <div class="auth-feature__icon-box" aria-hidden="true">🎁</div>
            <div class="auth-feature__content">
              <h2 class="auth-feature__title">Toutes vos envies réunies</h2>
              <p class="auth-feature__desc">
                Photos, liens marchands, descriptions et prix pour chaque fête ou anniversaire.
              </p>
            </div>
          </div>

          <div class="auth-feature">
            <div class="auth-feature__icon-box" aria-hidden="true">🔗</div>
            <div class="auth-feature__content">
              <h2 class="auth-feature__title">Partage direct et libre</h2>
              <p class="auth-feature__desc">
                Un simple lien sécurisé à envoyer à vos proches, consultable sans installer d'application.
              </p>
            </div>
          </div>

          <div class="auth-feature">
            <div class="auth-feature__icon-box" aria-hidden="true">🤫</div>
            <div class="auth-feature__content">
              <h2 class="auth-feature__title">Effet de surprise garantie</h2>
              <p class="auth-feature__desc">
                Vos proches réservent les cadeaux entre eux. Pour vous, tout reste secret jusqu'au déballage !
              </p>
            </div>
          </div>
        </div>
      </aside>

      <!-- Colonne Droite : Carte Formulaire -->
      <section class="auth-form-card">
        <header class="auth-form-card__header">
          <h2 class="auth-form-card__title">{{ title }}</h2>
          <p class="auth-form-card__subtitle">{{ subtitle }}</p>
        </header>

        <!-- Slot pour le formulaire et les alertes -->
        <slot />

        <!-- Slot pour le pied de carte (liens alternatifs) -->
        <footer v-if="$slots.footer" class="auth-form-card__footer">
          <slot name="footer" />
        </footer>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
defineProps<{
  title: string
  subtitle: string
}>()
</script>

<style lang="scss">
@use '@/assets/styles/mixins' as *;

.auth-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #f4f6fb;
  padding: 2rem 1.5rem;

  @include mobile {
    padding: 1rem;
    align-items: flex-start;
  }

  .auth-container {
    max-width: 1200px;
    width: 100%;
    background: var(--color-surface);
    border-radius: 28px;
    box-shadow: 0 10px 40px rgba(0, 30, 55, 0.06);
    border: 1px solid rgba(0, 30, 55, 0.04);
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 3rem;
    padding: 3.5rem 3rem;
    align-items: center;

    @media (max-width: #{$breakpoint-desktop - 1px}) {
      display: flex;
      flex-direction: column;
      gap: 2rem;
      padding: 2rem 1.25rem;
      border-radius: 20px;
    }

    @include wide {
      max-width: 1320px;
      padding: 4.5rem 4rem;
      gap: 4rem;
    }
  }

  // Colonne Gauche : Présentation & Features
  .auth-intro {
    display: flex;
    flex-direction: column;

    @media (max-width: #{$breakpoint-desktop - 1px}) {
      display: contents;
    }

    &__header {
      @media (max-width: #{$breakpoint-desktop - 1px}) {
        order: 1;
      }
    }

    &__brand {
      margin-bottom: 2rem;

      @media (max-width: #{$breakpoint-desktop - 1px}) {
        margin-bottom: 1.25rem;
      }

      &-link {
        display: inline-flex;
        align-items: center;
        gap: 0.65rem;
        text-decoration: none;
        color: inherit;

        &:focus-visible {
          outline: 2px solid var(--color-primary-light);
          outline-offset: 4px;
          border-radius: var(--radius-sm);
        }
      }

      &-name {
        font-family: var(--font-heading);
        font-size: 1.4rem;
        font-weight: 800;
        color: var(--color-primary);
      }

      &-accent {
        color: var(--color-primary-light);
      }
    }

    &__logo {
      width: 34px;
      height: 34px;
    }

    &__title {
      font-family: var(--font-heading);
      font-size: 2.1rem;
      font-weight: 800;
      color: var(--color-primary);
      line-height: 1.25;
      margin-bottom: 1rem;
      letter-spacing: -0.02em;

      span {
        color: var(--color-primary);
      }

      @include mobile {
        font-size: 1.65rem;
      }

      @include wide {
        font-size: 2.5rem;
      }
    }

    &__desc {
      font-size: 0.95rem;
      color: var(--color-text-body);
      line-height: 1.55;
      margin-bottom: 2.25rem;

      @media (max-width: #{$breakpoint-desktop - 1px}) {
        margin-bottom: 0.5rem;
      }

      @include wide {
        font-size: 1.1rem;
      }
    }
  }

  .auth-features {
    display: flex;
    flex-direction: column;
    gap: 1.35rem;

    @media (max-width: #{$breakpoint-desktop - 1px}) {
      order: 3;
      padding-top: 1.5rem;
      border-top: 1px solid var(--color-border);
      margin-top: 0.5rem;
    }
  }

  .auth-feature {
    display: flex;
    align-items: flex-start;
    gap: 1rem;

    &__icon-box {
      width: 44px;
      height: 44px;
      flex-shrink: 0;
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
      box-shadow: 0 2px 6px rgba(0, 30, 55, 0.03);
    }

    &__content {
      flex: 1;
    }

    &__title {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--color-primary);
      margin-bottom: 0.2rem;

      @include wide {
        font-size: 1.05rem;
      }
    }

    &__desc {
      font-size: 0.82rem;
      color: var(--color-text-muted);
      line-height: 1.45;

      @include wide {
        font-size: 0.92rem;
      }
    }
  }

  // Colonne Droite : Carte Formulaire
  .auth-form-card {
    background: var(--color-surface);
    border-radius: 20px;
    box-shadow: 0 10px 40px rgba(0, 30, 55, 0.08);
    border: 1px solid #f0f2f7;
    padding: 2.5rem 2rem;

    @media (max-width: #{$breakpoint-desktop - 1px}) {
      order: 2;
      padding: 1.5rem 1.25rem;
      box-shadow: none;
      border: 1px solid var(--color-border-light);
    }

    &__header {
      text-align: center;
      margin-bottom: 1.75rem;
    }

    &__title {
      font-family: var(--font-heading);
      font-size: 1.55rem;
      font-weight: 800;
      color: var(--color-primary);
      margin-bottom: 0.4rem;

      @include wide {
        font-size: 1.75rem;
      }
    }

    &__subtitle {
      font-size: 0.85rem;
      color: var(--color-text-muted);
      line-height: 1.4;

      @include wide {
        font-size: 0.95rem;
      }
    }

    &__footer {
      margin-top: 1.5rem;
      text-align: center;
      font-size: 0.85rem;
      color: var(--color-text-muted);

      @include wide {
        font-size: 0.92rem;
      }
    }
  }

  // Éléments de formulaire partagés
  .auth-form {
    display: flex;
    flex-direction: column;
    gap: 1.15rem;
  }

  .form-group {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;

    &__header {
      display: flex;
      align-items: center;
      justify-content: space-between;
    }

    &__label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--color-primary);

      @include wide {
        font-size: 0.92rem;
      }
    }

    &__required {
      color: #de4343;
    }

    &__toggle-password {
      background: none;
      border: none;
      font-size: 0.78rem;
      color: var(--color-primary-light);
      font-weight: 600;
      cursor: pointer;
      padding: 0.15rem 0.3rem;
      border-radius: var(--radius-sm);

      &:hover {
        text-decoration: underline;
      }

      &:focus-visible {
        outline: 2px solid var(--color-primary-light);
        outline-offset: 2px;
      }
    }

    &__input {
      width: 100%;
      padding: 0.65rem 0.85rem;
      font-family: var(--font-body);
      font-size: 0.9rem;
      color: var(--color-primary);
      background: var(--color-surface);
      border: 1px solid #d8dee6;
      border-radius: 8px;
      transition: border-color var(--transition-fast), box-shadow var(--transition-fast);

      @include wide {
        padding: 0.8rem 1rem;
        font-size: 1rem;
      }

      &::placeholder {
        color: #94a3b8;
        font-size: 0.85rem;
      }

      &:focus {
        outline: none;
        border-color: var(--color-primary-light);
        box-shadow: 0 0 0 3px rgba(33, 150, 243, 0.15);
      }

      &--error {
        border-color: #de4343;
        background-color: #fff9f9;

        &:focus {
          border-color: #de4343;
          box-shadow: 0 0 0 3px rgba(222, 67, 67, 0.15);
        }
      }
    }

    &__error {
      font-size: 0.78rem;
      font-weight: 600;
      color: #de4343;
      margin-top: 0.15rem;
    }
  }

  .btn-submit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem 1.25rem;
    font-family: var(--font-body);
    font-size: 0.95rem;
    font-weight: 700;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    background: #de4343;
    color: var(--color-surface);
    transition: background-color var(--transition-fast), transform var(--transition-fast);
    margin-top: 0.5rem;

    @include wide {
      padding: 0.9rem 1.5rem;
      font-size: 1.05rem;
    }

    &:hover:not(:disabled) {
      background: #c83232;
    }

    &:focus-visible {
      outline: 2px solid var(--color-primary);
      outline-offset: 3px;
    }

    &:disabled {
      opacity: 0.7;
      cursor: not-allowed;
    }

    &--full {
      width: 100%;
    }

    &__spinner {
      width: 16px;
      height: 16px;
      border: 2px solid rgba(255, 255, 255, 0.3);
      border-top-color: var(--color-surface);
      border-radius: 50%;
      animation: spin 0.75s linear infinite;
    }
  }

  .auth-alert {
    padding: 0.75rem 1rem;
    border-radius: 8px;
    margin-bottom: 1.25rem;
    font-size: 0.85rem;
    line-height: 1.4;

    &--error {
      background: var(--color-danger-bg);
      color: var(--color-danger);
      border: 1px solid var(--color-danger);
    }
  }

  .auth-link {
    color: var(--color-primary);
    font-weight: 700;
    text-decoration: underline;

    &:hover {
      color: var(--color-primary-light);
    }
  }
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}
</style>
