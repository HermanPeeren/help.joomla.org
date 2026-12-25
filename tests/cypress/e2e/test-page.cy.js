describe('The page to try all help keys', () => {
  it('lists the keys of the chosen version', () => {
    cy.readFile('../../etc/help-keys.json').then(({ keys }) => {
      cy.visit('/test');
      cy.get('nav a:not([hidden])').should('have.length', Object.keys(keys).length);
    });

    cy.readFile('../../etc/joomla3-help-pages.json').then(pages => {
      cy.get('#version').select('310');
      cy.get('nav a:not([hidden])').should('have.length', Object.keys(pages).length);
    });
  });

  it('searches in the keys', () => {
    cy.visit('/test');
    cy.get('#search').type('articles: featured');
    cy.get('nav a:not([hidden])').should('have.length', 1).and('have.text', 'Articles: Featured');
  });

  it('opens a page in the chosen language', () => {
    cy.visit('/test');
    cy.get('#lang').clear();
    cy.get('#lang').type('nl');
    cy.get('nav a[data-key="Articles"]').click();
    cy.get('iframe').its('0.contentDocument').should(document => {
      expect(document.querySelector('h1')?.textContent).to.equal('Dutch title of articles');
    });
  });

  it('is not available on a live site', () => {
    cy.task('configure', { guide: { test_page: false } });
    cy.request({ url: '/test', failOnStatusCode: false }).its('status').should('equal', 404);
  });
});
