@once
<link rel="stylesheet" href="{{ asset('assets/front/css/pricing-showcase.css?v=' . @filemtime(public_path('assets/front/css/pricing-showcase.css'))) }}">
<style>
  /* Hide breadcrumb */
  .page-title-area { display: none !important; }

  /* ── Page wrapper ── */
  .modern-pricing-page-wrapper {
    background-color: #fafbfc !important;
  }

  /* ── Centered hero header ── */
  .pricing-hero-center {
    text-align: center;
    padding: 56px 0 0;
  }
  .pricing-eyebrow-badge {
    display: inline-block;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    color: #ff5a2c;
    margin-bottom: 14px;
  }
  .pricing-hero-center h1 {
    font-size: 40px;
    font-weight: 900;
    color: #0f172a;
    line-height: 1.15;
    margin-bottom: 14px;
  }
  .pricing-hero-center h1 span,
  .pricing-hero-center h1 strong {
    color: #ff5a2c;
    font-weight: 900;
  }
  .pricing-hero-center .subtitle {
    font-size: 16px;
    color: #64748b;
    margin-bottom: 20px;
  }

  @media (max-width: 768px) {
    .pricing-hero-center h1 { font-size: 28px; }
  }

  /* ── Mobile Plan Features Popup Modal ── */
  .plan-feats-mobile-overlay {
    position: fixed;
    inset: 0;
    z-index: 1000010;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity 0.2s ease, visibility 0.2s ease;
  }

  .plan-feats-mobile-overlay.open {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
  }

  .plan-feats-mobile-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
  }

  .plan-feats-mobile-box {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 360px;
    max-height: 82vh;
    overflow: visible;
    background: #ffffff;
    border-radius: 18px;
    padding: 24px 16px 16px;
    box-shadow: 0 22px 50px rgba(0, 0, 0, 0.28);
    border: 2.5px solid #ff5a2c;
    display: flex;
    flex-direction: column;
  }

  .plan-feats-mobile-box.tone-basic,
  .plan-feats-mobile-box.tone-enterprise {
    border-color: #0f172a;
    box-shadow: 0 22px 50px rgba(15, 23, 42, 0.30), 0 0 0 4px rgba(15, 23, 42, 0.12);
  }

  .plan-feats-mobile-box.tone-recommended {
    border-color: #ff5a2c;
    box-shadow: 0 22px 50px rgba(255, 90, 44, 0.30), 0 0 0 4px rgba(255, 90, 44, 0.16);
  }

  .plan-feats-mobile-box.tone-best-value {
    border-color: #f59e0b;
    box-shadow: 0 22px 50px rgba(245, 158, 11, 0.30), 0 0 0 4px rgba(245, 158, 11, 0.18);
  }

  .plan-feats-mobile-badge {
    position: absolute;
    top: -13px;
    left: 50%;
    transform: translateX(-50%);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 4px 16px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.7px;
    text-transform: uppercase;
    color: #ffffff;
    white-space: nowrap;
    box-shadow: 0 6px 14px rgba(0, 0, 0, 0.18);
    background: linear-gradient(135deg, #ff6b35, #ff3b1f);
  }

  .plan-feats-mobile-badge.badge-basic,
  .plan-feats-mobile-badge.badge-enterprise {
    background: linear-gradient(135deg, #1e293b, #0f172a);
  }

  .plan-feats-mobile-badge.badge-recommended {
    background: linear-gradient(135deg, #ff6b35, #ff3b1f);
  }

  .plan-feats-mobile-badge.badge-best-value {
    background: linear-gradient(135deg, #fbbf24, #f97316);
  }

  .plan-feats-mobile-close {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: none;
    background: #ff5a2c;
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    cursor: pointer;
  }

  .plan-feats-mobile-header {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 6px;
    padding-top: 6px;
    margin-bottom: 10px;
  }

  .plan-feats-mobile-title {
    margin: 0;
    font-size: 20px;
    font-weight: 800;
    color: #0f172a;
  }

  .plan-feats-mobile-price {
    display: inline-flex;
    align-items: baseline;
    justify-content: center;
    gap: 4px;
    font-size: 30px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.1;
  }

  .plan-feats-mobile-amount {
    font-size: 30px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.5px;
  }

  .plan-feats-mobile-period {
    font-size: 14px;
    font-weight: 600;
    color: #64748b;
  }

  .plan-feats-mobile-subtitle {
    font-size: 12px;
    font-weight: 700;
    color: #16a34a;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px solid #e2e8f0;
  }

  .plan-feats-mobile-list {
    margin: 0 0 14px !important;
    max-height: 44vh;
    overflow-y: auto;
    padding-right: 4px;
    grid-template-columns: 1fr !important;
    gap: 6px !important;
  }

  .plan-feats-mobile-list li {
    justify-content: flex-start !important;
    text-align: left !important;
    font-size: 13px !important;
    padding: 3px 0 !important;
  }

  /* Change orange checkmark circles to green in compare table, keeping cancel marks red */
  .feat-check-circle:not(.times):not(.muted):not(.detail) {
    background: #10b981 !important;
    color: #ffffff !important;
    box-shadow: none !important;
  }

  /* Blinking animation for Hero Badge */
  .hero-badge {
    animation: heroBadgeBlink 1.5s ease-in-out infinite !important;
  }

  @keyframes heroBadgeBlink {
    0%, 100% {
      opacity: 1;
      border-color: rgba(255, 90, 44, 0.6);
      box-shadow: 0 0 0 0 rgba(255, 90, 44, 0.4);
      transform: scale(1);
    }
    50% {
      border-color: rgba(255, 90, 44, 1);
      box-shadow: 0 0 16px 4px rgba(255, 90, 44, 0.45);
      transform: scale(1.03);
    }
  }

  /* Animated clicking hand icon */
  .animated-click-hand {
    display: inline-block !important;
    margin-left: 6px !important;
    font-size: 16px !important;
    animation: handClickPulse 1.2s cubic-bezier(0.25, 1, 0.5, 1) infinite !important;
    transform-origin: bottom right;
  }

  @keyframes handClickPulse {
    0%, 100% {
      transform: translate(0, 0) scale(1) rotate(0deg);
    }
    30% {
      transform: translate(-3px, -3px) scale(1.22) rotate(-12deg);
    }
    55% {
      transform: translate(1px, 1px) scale(0.88) rotate(6deg);
    }
    75% {
      transform: translate(-1px, -1px) scale(1.08) rotate(-4deg);
    }
  }
</style>
@endonce
