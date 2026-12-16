@extends('layouts.frontend')

@section('body_class', 'page-about')

@section('content')
<!-- =========================================================
     PAGE HEADER
========================================================== -->
<section class="about-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-6">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">About us</li>
          </ol>
        </nav>
        <h1 class="page-title">We translate the papers that move people's lives forward</h1>
        <p class="page-lead">A visa, a university place, a new job abroad. Behind each one is a document that has to be translated exactly right. That's the only kind of work we do.</p>
        <div class="about-hero-cta">
          <a href="{{ route('order') }}" class="btn btn-brand btn-lg">Start your order</a>
          <a href="#team" class="btn btn-outline-ink btn-lg">Meet the team</a>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="about-collage">
          <div class="collage-main"><img src="https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=900&h=1000&fit=crop" alt="The Burok team reviewing translations together"></div>
          <div class="collage-side"><img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=600&h=600&fit=crop" alt="Linguists working on laptops"></div>
          <div class="collage-badge">
            <strong>Since 2014</strong>
            <span>Certified translation is all we do</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     STATS
========================================================== -->
<section class="stats about-stats">
  <div class="container">
    <div class="stats-box">
      <div class="row g-4 text-center">
        <div class="col-6 col-md-3"><div class="stat"><span class="stat-num"><span class="counter" data-target="{{ $stats['documents']['value'] }}">0</span>{{ $stats['documents']['suffix'] }}</span><span class="stat-label">Documents translated</span></div></div>
        <div class="col-6 col-md-3"><div class="stat"><span class="stat-num"><span class="counter" data-target="{{ $stats['linguists']['value'] }}">0</span>{{ $stats['linguists']['suffix'] }}</span><span class="stat-label">Certified linguists</span></div></div>
        <div class="col-6 col-md-3"><div class="stat"><span class="stat-num"><span class="counter" data-target="96">0</span></span><span class="stat-label">Countries served</span></div></div>
        <div class="col-6 col-md-3"><div class="stat"><span class="stat-num"><span class="counter" data-target="12">0</span></span><span class="stat-label">Years in business</span></div></div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     STORY + MILESTONES
========================================================== -->
<section class="section story-section">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-5">
        <div class="story-sticky">
          <div class="section-head text-start mb-4">
            <h2>How Burok started</h2>
          </div>
          <div class="story-text">
            <p>In 2014 our founder needed her own birth certificate translated for a student visa. The first agency took two weeks. The second misspelled her mother's name. The visa was delayed by a month.</p>
            <p>She started Burok with a simple rule: every official document is translated by a certified native speaker and then checked line by line by a second linguist. Names, dates and numbers are never left to chance.</p>
            <p>Twelve years later, that rule hasn't changed. The team has grown to three offices and more than 1,200 linguists, and the reviews still mention the same thing: it was right the first time.</p>
          </div>
        </div>
      </div>
      <div class="col-lg-7">
        <ol class="milestones list-unstyled">
          <li>
            <span class="ms-year">2014</span>
            <div class="ms-body"><h3>Founded in New York</h3><p>Three linguists, one shared office and our first 400 orders.</p></div>
          </li>
          <li>
            <span class="ms-year">2016</span>
            <div class="ms-body"><h3>ATA corporate membership</h3><p>Joined the American Translators Association and launched the acceptance guarantee.</p></div>
          </li>
          <li>
            <span class="ms-year">2018</span>
            <div class="ms-body"><h3>24-hour delivery</h3><p>Rebuilt our workflow so most certified orders are delivered the next day.</p></div>
          </li>
          <li>
            <span class="ms-year">2021</span>
            <div class="ms-body"><h3>London and Dhaka offices</h3><p>Round-the-clock support across three time zones, with a linguist team in South Asia.</p></div>
          </li>
          @feature('business_accounts') {{-- switched off: config/features.php --}}
          <li>
            <span class="ms-year">2024</span>
            <div class="ms-body"><h3>Business accounts and API</h3><p>Law firms and universities can now send documents straight from their own systems.</p></div>
          </li>
          @endfeature
          <li class="ms-now">
            <span class="ms-year">2026</span>
            <div class="ms-body"><h3>240,000 documents and counting</h3><p>70+ languages, 1,200 linguists and an average rating of 4.9 out of 5.</p></div>
          </li>
        </ol>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     VALUES
========================================================== -->
<section class="section values-section bg-mint">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>What we hold ourselves to</h2>
          <p>Four promises that shape every order, from a single page to a thousand.</p>
        </div>
      </div>
    </div>
    <div class="row g-4">
      <div class="col-sm-6 col-lg-3">
        <div class="value-card">
          <div class="value-icon"><i class="fa-solid fa-bullseye"></i></div>
          <h3>Exact, not close</h3>
          <p>A wrong date can cost months. Two linguists check every name, number and stamp.</p>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="value-card">
          <div class="value-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
          <h3>People first</h3>
          <p>Our customers are often under pressure. We answer quickly, clearly and kindly.</p>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="value-card">
          <div class="value-icon"><i class="fa-solid fa-scale-balanced"></i></div>
          <h3>Fair and upfront</h3>
          <p>One published price, no hidden fees, and a refund if we don't deliver on time.</p>
        </div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="value-card">
          <div class="value-icon"><i class="fa-solid fa-user-shield"></i></div>
          <h3>Private by default</h3>
          <p>Encrypted files, signed NDAs and deletion on request. Your documents stay yours.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     HOW WE CHOOSE LINGUISTS
========================================================== -->
<section class="section linguists-section">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5 order-lg-2">
        <div class="linguist-visual">
          <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=800&h=900&fit=crop" alt="A certified linguist at work">
          <div class="linguist-stat">
            <strong>1 in 14</strong>
            <span>applicants passes our tests</span>
          </div>
        </div>
      </div>
      <div class="col-lg-7 order-lg-1">
        <div class="section-head text-start">
          <h2>How we choose our linguists</h2>
          <p>Every translator goes through four checks before they see a customer's document.</p>
        </div>
        <ol class="check-steps list-unstyled">
          <li><span>1</span><div><strong>Credentials</strong><p>A translation degree or professional certification, and at least five years of experience.</p></div></li>
          <li><span>2</span><div><strong>Native language test</strong><p>They only translate into their native language, and we test it.</p></div></li>
          <li><span>3</span><div><strong>Official documents test</strong><p>A timed test on real certificates, transcripts and legal forms, graded by two reviewers.</p></div></li>
          <li><span>4</span><div><strong>Ongoing review</strong><p>Every tenth order is audited, and customer feedback goes straight to the linguist.</p></div></li>
        </ol>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     TEAM
========================================================== -->
<section class="section team-section bg-mint" id="team">
  <div class="container">
    <div class="row align-items-end g-4 mb-4">
      <div class="col-lg-7">
        <div class="section-head text-start mb-0">
          <h2>The people behind Burok</h2>
          <p>A small leadership team, a large community of linguists, and support staff in three time zones.</p>
        </div>
      </div>
    </div>
    <div class="row g-4">
      <div class="col-6 col-lg-3">
        <article class="team-card">
          <div class="team-photo"><img src="https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=600&h=700&fit=crop" alt="Sadia Rahman"></div>
          <div class="team-body">
            <h3>Sadia Rahman</h3>
            <span class="team-role">Founder and CEO</span>
            <p class="team-langs">Bengali, English, Arabic</p>
            <a href="#" class="team-link" aria-label="Sadia Rahman on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
          </div>
        </article>
      </div>
      <div class="col-6 col-lg-3">
        <article class="team-card">
          <div class="team-photo"><img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=600&h=700&fit=crop" alt="Daniel Brooks"></div>
          <div class="team-body">
            <h3>Daniel Brooks</h3>
            <span class="team-role">Head of Quality</span>
            <p class="team-langs">German, French, English</p>
            <a href="#" class="team-link" aria-label="Daniel Brooks on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
          </div>
        </article>
      </div>
      <div class="col-6 col-lg-3">
        <article class="team-card">
          <div class="team-photo"><img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=600&h=700&fit=crop" alt="Lucía Fernández"></div>
          <div class="team-body">
            <h3>Lucía Fernández</h3>
            <span class="team-role">Linguist Community Lead</span>
            <p class="team-langs">Spanish, Portuguese, English</p>
            <a href="#" class="team-link" aria-label="Lucía Fernández on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
          </div>
        </article>
      </div>
      <div class="col-6 col-lg-3">
        <article class="team-card">
          <div class="team-photo"><img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=600&h=700&fit=crop" alt="Tanvir Hasan"></div>
          <div class="team-body">
            <h3>Tanvir Hasan</h3>
            <span class="team-role">Head of Engineering</span>
            <p class="team-langs">Bengali, Hindi, English</p>
            <a href="#" class="team-link" aria-label="Tanvir Hasan on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     MEMBERSHIPS
========================================================== -->
<section class="section trust-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>Standards we work to</h2>
        </div>
      </div>
    </div>
    <div class="row g-3 g-lg-4">
      <div class="col-6 col-lg-3"><div class="cred"><i class="fa-solid fa-award"></i><strong>ATA corporate member</strong><small>Since 2016</small></div></div>
      <div class="col-6 col-lg-3"><div class="cred"><i class="fa-solid fa-list-check"></i><strong>ISO 17100 process</strong><small>Translate, then review</small></div></div>
      <div class="col-6 col-lg-3"><div class="cred"><i class="fa-solid fa-notes-medical"></i><strong>HIPAA-aligned</strong><small>For medical records</small></div></div>
      <div class="col-6 col-lg-3"><div class="cred"><i class="fa-solid fa-lock"></i><strong>GDPR compliant</strong><small>EU data protection</small></div></div>
    </div>
  </div>
</section>

<!-- =========================================================
     JOIN US
========================================================== -->
<section class="join-section">
  <div class="container">
    <div class="join-box">
      <div class="row g-0 align-items-stretch">
        <div class="col-lg-7">
          <div class="join-body">
            <h2>Are you a certified translator?</h2>
            <p>Join 1,200 linguists who work flexible hours on meaningful documents, with fair pay sent every two weeks.</p>
            <ul class="inline-list list-unstyled">
              <li><i class="fa-solid fa-house-laptop"></i>Work remotely</li>
              <li><i class="fa-solid fa-calendar-check"></i>Choose your hours</li>
              <li><i class="fa-solid fa-money-bill-wave"></i>Paid every two weeks</li>
            </ul>
            <a href="{{ route('translator') }}" class="btn btn-white btn-lg">Apply as a translator</a>
          </div>
        </div>
        <div class="col-lg-5">
          <div class="join-img"><img src="https://images.unsplash.com/photo-1551836022-d5d88e9218df?w=800&h=700&fit=crop" alt="A translator working from home"></div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection
