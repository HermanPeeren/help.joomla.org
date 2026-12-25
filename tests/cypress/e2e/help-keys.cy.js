describe('Help keys', () => {
  const guideUrl = Cypress.expose('guideUrl');
  const notFound = 'Help page not found';
  const notSupported = 'This version of Joomla is no longer supported';

  // No answer here may depend on the guide
  const noGuideRequests = () => cy.task('getGuideRequests').should('deep.equal', []);

  ['Help40', 'Help44', 'Help54', 'Help62', 'Help70'].forEach(version => {
    it(`shows the page of the guide for ${version}`, () => {
      cy.requestHelp(`${version}:Articles:_Edit`).shouldHaveHeading('Title of articles-edit').its('status').should('equal', 200);
    });
  });

  it('redirects Joomla 3 to the static page', () => {
    cy.requestHelp('Help310:Start_Here').then(response => {
      expect(response.status).to.equal(302);
      expect(response.headers.location).to.equal(`${guideUrl}/help3/Start_Here.html`);
    });

    cy.visit('/proxy?keyref=Help310:Start_Here');
    cy.get('h1').should('have.text', 'Static page of Joomla 3');
    noGuideRequests();
  });

  ['Help25:Content', 'Help15:screen.content', 'Help17:Menus'].forEach(keyref => {
    it(`says that the version is no longer supported for ${keyref}`, () => {
      cy.requestHelp(keyref).shouldHaveHeading(notSupported).its('status').should('equal', 200);
      noGuideRequests();
    });
  });

  it('says the same for the oldest type of address', () => {
    cy.request('/?task=findkey&keyref=screen.content').shouldHaveHeading(notSupported);
  });

  [
    ['an unknown key', 'Help62:No_Such_Page'],
    ['an unknown key of Joomla 3', 'Help310:No_Such_Page'],
    ['a key without a version', 'Articles'],
    ['an empty key', ''],
    ['a path', 'Help62:../../etc/config.json'],
    ['a path for Joomla 3', 'Help310:../../etc/config.json'],
    ['another site', 'Help62:https://evil.example/'],
    ['a new line', 'Help310:Start_Here\r\nX-Injected: 1'],
    ['a long key', `Help62:${'a'.repeat(4000)}`],
  ].forEach(([name, keyref]) => {
    it(`finds no page for ${name}`, () => {
      cy.requestHelp(keyref).shouldHaveHeading(notFound).then(response => {
        expect(response.status).to.equal(404);
        expect(response.headers).not.to.have.property('x-injected');
      });
      noGuideRequests();
    });
  });

  it('never shows the input in the page', () => {
    const script = '<script>alert(1)</script>';

    cy.requestHelp(`Help62:${script}`, script).its('body').should('not.contain', 'alert(1)');
    cy.requestHelp('Help62:Articles', `"${script}`).its('body').should('not.contain', 'alert(1)');
  });

  it('accepts no lists as input', () => {
    cy.request({ url: '/proxy?keyref[]=Help62:Articles&lang[]=en', failOnStatusCode: false })
      .shouldHaveHeading(notFound).its('status').should('equal', 404);
  });

  it('knows the older addresses', () => {
    cy.request('/proxy/index.php?keyref=Help62:Articles').shouldHaveHeading('Title of articles');
    cy.request('//proxy?keyref=Help62:Articles').shouldHaveHeading('Title of articles');
  });

  it('redirects all other addresses to the guide', () => {
    ['/', '/other/page', '/etc/config.json'].forEach(url => {
      cy.request({ url, followRedirect: false }).then(response => {
        expect(response.status).to.equal(302);
        expect(response.headers.location).to.equal('https://guide.joomla.org');
      });
    });
  });
});
