describe('When the guide does not work', () => {
  const heading = 'The help page is not available at the moment';

  ['error', 'silent'].forEach(mode => {
    it(`shows a message without details (${mode})`, () => {
      cy.task('setGuide', mode);
      cy.requestHelp('Help62:Articles').shouldHaveHeading(heading).then(response => {
        expect(response.status).to.equal(503);
        expect(response.duration).to.be.lessThan(6000);
        expect(response.body).not.to.match(/Secret|Exception|\.php|127\.0\.0\.1/);
      });
    });
  });

  it('leaves the guide alone for a while', () => {
    cy.task('setGuide', 'error');

    ['Articles', 'Articles', 'Menus', 'Users'].forEach(key => {
      cy.requestHelp(`Help62:${key}`).its('status').should('equal', 503);
    });

    cy.task('getGuideRequests').should('have.length', 1);
  });

  it('shows the older version of the page', () => {
    // Pages are old at once
    cy.task('configure', { guide: { lifetime: 0 } });
    cy.requestHelp('Help62:Articles').shouldHaveHeading('Title of articles');
    cy.task('setGuide', 'error');
    cy.requestHelp('Help62:Articles').shouldHaveHeading('Title of articles').its('status').should('equal', 200);
    cy.task('getGuideRequests').should('have.length', 2);
  });

  it('still helps the users of Joomla 3', () => {
    cy.task('setGuide', 'error');
    cy.requestHelp('Help310:Start_Here').its('status').should('equal', 302);
  });
});
