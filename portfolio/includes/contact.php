<?php
declare(strict_types=1);
?>
<section id="kontakt" class="pf-contact" aria-labelledby="kontakt-title">
  <div class="wrap">
    <div class="pf-contact-intro">
      <h2 id="kontakt-title">Skal vi arbejde sammen?</h2>
      <p>Fortæl mig lidt om din virksomhed, dine idéer eller den opgave, du står med, så tager vi den derfra.</p>
      <a href="mailto:info@ma-designmarketing.dk">info@ma-designmarketing.dk</a>
    </div>

    <form class="pf-contact-form" action="mailto:info@ma-designmarketing.dk" method="post" enctype="text/plain" novalidate>
      <div class="fields">
        <div class="field">
          <label for="contact-navn">Navn <span aria-hidden="true">*</span></label>
          <input type="text" id="contact-navn" name="navn" aria-describedby="contact-navn-error" autocomplete="name" maxlength="100" required>
          <p class="field-error" id="contact-navn-error"></p>
        </div>
        <div class="field">
          <label for="contact-virksomhed">Virksomhed</label>
          <input type="text" id="contact-virksomhed" name="virksomhed" aria-describedby="contact-virksomhed-error" autocomplete="organization" maxlength="100">
          <p class="field-error" id="contact-virksomhed-error"></p>
        </div>
        <div class="field">
          <label for="contact-email">E-mail <span aria-hidden="true">*</span></label>
          <input type="email" id="contact-email" name="email" aria-describedby="contact-email-error" autocomplete="email" maxlength="150" required>
          <p class="field-error" id="contact-email-error"></p>
        </div>
        <div class="field">
          <label for="contact-telefon">Telefonnummer</label>
          <input type="tel" id="contact-telefon" name="telefon" aria-describedby="contact-telefon-error" autocomplete="tel" maxlength="30">
          <p class="field-error" id="contact-telefon-error"></p>
        </div>
        <div class="field field-wide">
          <label for="contact-emne">Hvad kan jeg hjælpe med?</label>
          <select id="contact-emne" name="emne" aria-describedby="contact-emne-error">
            <option value="">Vælg en mulighed</option>
            <option>Social Media Management</option>
            <option>Content Creation</option>
            <option>Grafisk design</option>
            <option>Website</option>
            <option>Andet</option>
          </select>
          <p class="field-error" id="contact-emne-error"></p>
        </div>
        <div class="field field-wide">
          <label for="contact-besked">Besked <span aria-hidden="true">*</span></label>
          <textarea id="contact-besked" name="besked" aria-describedby="contact-besked-error" maxlength="1500" required rows="6"></textarea>
          <p class="field-error" id="contact-besked-error"></p>
        </div>
      </div>
      <div class="contact-notes">
        <p class="small">* Skal udfyldes</p>
        <a class="text-link" href="/privatlivspolitik.html">Privatlivspolitik</a>
      </div>
      <button type="submit" class="btn btn-pf">Send besked</button>
      <p class="small" role="status" aria-live="polite"></p>
    </form>
  </div>
</section>
