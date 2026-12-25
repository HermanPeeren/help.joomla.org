beforeEach(() => {
  cy.task('reset');
});

/**
 * Request a help page, as the Help button in Joomla does. The answer can be any status, and redirects are not followed.
 */
Cypress.Commands.add('requestHelp', (keyref, lang = 'en', headers = {}) => cy.request({
  url: '/proxy',
  qs: { keyref, lang },
  headers,
  failOnStatusCode: false,
  followRedirect: false,
}));

/**
 * Check the heading of a response of cy.request().
 */
Cypress.Commands.add('shouldHaveHeading', { prevSubject: true }, (response, heading) => {
  const page = new DOMParser().parseFromString(response.body, 'text/html');

  expect(page.querySelector('h1')?.textContent).to.equal(heading);

  return cy.wrap(response, { log: false });
});
