describe('Language', () => {
  const english = 'Title of articles';

  [
    ['a translation', 'nl-NL', 'Dutch title of articles'],
    ['a language without a country', 'nl', 'Dutch title of articles'],
    ['another variant of the language', 'de-AT', 'German title of articles'],
    ['a language without a translation', 'sv-SE', english],
    ['a translation of which the page is missing', 'fr-FR', english],
    ['no language', '', english],
    ['nonsense', '../../x', english],
  ].forEach(([name, lang, heading]) => {
    it(`shows the right page for ${name}`, () => {
      cy.requestHelp('Help62:Articles', lang).shouldHaveHeading(heading).its('status').should('equal', 200);
    });
  });

  it('accepts the language as part of the key', () => {
    cy.requestHelp('Help62:Articles/nl').shouldHaveHeading('Dutch title of articles');
  });

  it('lets the browser choose between variants', () => {
    cy.requestHelp('Help62:Articles', 'pt', { 'Accept-Language': 'pt-BR,pt;q=0.9' }).shouldHaveHeading('Brazilian title of articles');
    cy.requestHelp('Help62:Articles', 'pt', { 'Accept-Language': 'pt-PT,pt;q=0.9' }).shouldHaveHeading('Portuguese title of articles');
  });

  it('uses the language of the browser first if that is configured', () => {
    const headers = { 'Accept-Language': 'de-DE,de;q=0.9' };

    cy.requestHelp('Help62:Articles', 'nl', headers).shouldHaveHeading('Dutch title of articles');
    cy.task('configure', { guide: { language: 'browser' } });
    cy.requestHelp('Help62:Articles', 'nl', headers).shouldHaveHeading('German title of articles');
  });

  it('uses the configured fallbacks', () => {
    cy.task('configure', { guide: { fallbacks: { 'fy-NL': 'nl-NL' } } });
    cy.requestHelp('Help62:Articles', 'fy-NL').shouldHaveHeading('Dutch title of articles');
  });

  it('shows languages that are written from right to left', () => {
    cy.visit('/proxy?keyref=Help62:Articles&lang=fa');
    cy.get('html').should('have.attr', 'lang', 'fa-IR').and('have.attr', 'dir', 'rtl');
    cy.get('h1').should('have.css', 'direction', 'rtl');
  });
});
