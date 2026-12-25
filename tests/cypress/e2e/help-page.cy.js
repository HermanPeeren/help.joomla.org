describe('A help page of Joomla 4 and later', () => {
  const guideUrl = Cypress.expose('guideUrl');
  let violations;

  const visit = key => {
    violations = [];

    cy.visit(`/proxy?keyref=Help62:${key}&lang=en`, {
      onBeforeLoad(win) {
        win.addEventListener('securitypolicyviolation', event => violations.push(event.effectiveDirective));
      },
    });
  };

  it('shows the article of the guide with its layout and images', () => {
    visit('Articles');

    cy.title().should('equal', 'Title of articles');
    cy.get('h1').should('have.text', 'Title of articles').and('have.css', 'color', 'rgb(1, 2, 3)');
    cy.get('img[alt="Screen"]').should($image => expect($image[0].naturalWidth).to.equal(1));
    cy.get('footer').contains('a', `${guideUrl}/help-pages-references/articles/articles`);
    cy.then(() => expect(violations).to.deep.equal([]));
  });

  it('opens links in a new tab, except those within the page', () => {
    visit('Articles');

    cy.contains('a', 'Other page').should('have.attr', 'href', `${guideUrl}/user-guide`).and('have.attr', 'target', '_blank');
    cy.contains('a', 'Within the page').should('not.have.attr', 'target');
    cy.contains('a', 'Within the page').click();
    cy.location('hash').should('equal', '#description');
  });

  it('removes everything from the article that could do harm', () => {
    visit('Users');

    cy.get('#kept').should('have.text', 'Text that stays').and('not.have.attr', 'style');
    cy.get('#kept').click();
    cy.get('#bad-link').should('not.have.attr', 'href');
    cy.get('main').find('script, iframe, form, input, button, svg, [onclick], [onerror]').should('not.exist');
    cy.window().should('not.have.property', 'hacked');
  });

  it('blocks scripts that are not from this site', () => {
    visit('Articles');

    cy.document().then(document => {
      const script = document.createElement('script');

      script.textContent = 'window.hacked = 1';
      document.body.append(script);
    });

    cy.window().should('not.have.property', 'hacked');
    cy.wrap(null).should(() => expect(violations).to.include('script-src-elem'));
  });

  it('asks the guide only once for the same page', () => {
    cy.requestHelp('Help62:Articles');
    cy.requestHelp('Help54:Articles');
    cy.task('getGuideRequests').should('deep.equal', ['/help-pages-references/articles/articles?tmpl=component']);
  });
});
