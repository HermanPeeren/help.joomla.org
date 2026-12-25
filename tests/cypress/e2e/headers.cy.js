describe('Headers', () => {
  const pages = {
    'a help page': 'Help62:Articles',
    'a redirect': 'Help310:Start_Here',
    'an old version': 'Help25:Content',
    'an unknown key': 'Help62:No_Such_Page',
  };

  Object.entries(pages).forEach(([name, keyref]) => {
    it(`has the security headers on ${name}`, () => {
      cy.requestHelp(keyref).its('headers').then(headers => {
        expect(headers['x-content-type-options']).to.equal('nosniff');
        expect(headers['content-security-policy']).to.match(/^default-src 'none'; script-src 'self';/).and.not.to.contain('unsafe');
        expect(headers).not.to.have.property('set-cookie');
      });
    });
  });

  it('allows every Joomla site to show the help in a frame', () => {
    cy.requestHelp('Help62:Articles').its('headers').then(headers => {
      expect(headers).not.to.have.property('x-frame-options');
      expect(headers['content-security-policy']).not.to.contain('frame-ancestors');
    });
  });

  it('lets only the browser of the visitor keep a page', () => {
    cy.requestHelp('Help62:Articles').its('headers').then(headers => {
      expect(headers['cache-control']).to.equal('private, max-age=900');
      expect(headers.vary).to.equal('Accept-Language');
    });
  });

  it('refuses to receive data', () => {
    ['POST', 'PUT', 'DELETE'].forEach(method => {
      cy.request({ method, url: '/proxy', failOnStatusCode: false })
        .shouldHaveHeading("This page can't be shown").its('status').should('equal', 405);
    });
  });
});
