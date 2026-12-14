<?php

use CRM_Certificate_Test_Fabricator_Contact as ContactFabricator;

/**
 * CompuCert.Getcontactcertificates API Test Case
 *
 * @group headless
 */
class api_v3_CompuCertificate_GetcontactcertificatesTest extends BaseHeadlessTest {

  use \Civi\Test\Api3TestTrait;
  use CRM_Certificate_Test_Helper_Case;
  use CRM_Certificate_Test_Helper_Event;
  use CRM_Certificate_Test_Helper_Session;
  use CRM_Certificate_Test_Helper_Membership;
  use CRM_Certificate_Test_Helper_Certificate;

  /**
   * Holds logged in contact/case client id.
   *
   * @var int
   */
  private $client_id;

  public function setUp(): void {
    parent::setUp();
    $contact = ContactFabricator::fabricate();
    $this->registerCurrentLoggedInContactInSession($contact['id']);
    $this->client_id = $contact['id'];
  }

  /**
   * Test that the api returns available cases certificate for
   * the logged-in contact.
   */
  public function testCaseCertficateIsReturnedForLoggedInContact() {
    $caseParam = ['client_id' => $this->client_id];
    $case = $this->createCaseCertificate($caseParam);

    $param = ['entity' => 'case'];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals(1, $results['count']);
    $this->assertEquals($case['id'], $results['values'][0]['case_id']);
  }

  /**
   * Test that the api returns available cases certificate for
   * the contact ID passed to the API request.
   */
  public function testCaseCertficateIsReturnedForContactIdPassedInAPIParam() {
    $client = CRM_Certificate_Test_Fabricator_Contact::fabricate();
    $creator = CRM_Certificate_Test_Fabricator_Contact::fabricate();

    $caseParam = ['creator_id' => $creator['id'], 'client_id' => $client['id']];
    $case = $this->createCaseCertificate($caseParam);

    $param = ['entity' => 'case', 'contact_id' => $client['id']];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals(1, $results['count']);
    $this->assertEquals($case['id'], $results['values'][0]['case_id']);
  }

  /**
   * Test that the api returns available events certificate for
   * the logged-in contact.
   */
  public function testEventCertficateIsReturnedForLoggedInContact() {
    $participant = $this->createParticipant(['contact_id' => $this->client_id]);
    $this->createEventCertificate(
      [
        'linked_to' => [$participant['event_id']],
        'statuses'  => [$participant['participant_status_id']],
      ]
    );

    $param = ['entity' => 'event'];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals(1, $results['count']);
    $this->assertEquals($participant['id'], $results['values'][0]['participant_id']);
  }

  /**
   * Test that the api returns available events certificate for
   * the contact ID passed to the API request.
   */
  public function testEventCertficateIsReturnedForContactIdPassedInAPIParam() {
    $participant = $this->createParticipant();
    $this->createEventCertificate(
      [
        'linked_to' => [$participant['event_id']],
        'statuses'  => [$participant['participant_status_id']],
      ]
    );

    $contact = $participant['contact'];

    $param = ['entity' => 'event', 'contact_id' => $contact['id']];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals($participant['id'], $results['values'][0]['participant_id']);
  }

  /**
   * Test that the api returns available memberships certificate for
   * the logged-in contact.
   */
  public function testMembershipCertficateIsReturnedForLoggedInContact() {
    $membership = $this->createMembership(['contact_id' => $this->client_id]);
    $this->createMembershipCertificate(
      [
        'linked_to' => [$membership['membership_type_id']],
        'statuses'  => [$membership['status_id']],
      ]
    );

    $param = ['entity' => 'membership'];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals(1, $results['count']);
    $this->assertEquals($membership['id'], $results['values'][0]['membership_id']);
  }

  /**
   * Test that the api returns available memberships certificate for
   * the contact ID passed to the API request.
   */
  public function testMembershipCertficateIsReturnedForContactIdPassedInAPIParam() {
    $membership = $this->createMembership();
    $this->createMembershipCertificate(
      [
        'linked_to' => [$membership['membership_type_id']],
        'statuses'  => [$membership['status_id']],
      ]
    );

    $contact = $membership['contact'];

    $param = ['entity' => 'membership', 'contact_id' => $contact['id']];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals($membership['id'], $results['values'][0]['membership_id']);
  }

  /**
   * Test that the api does not return expired memberships certificate.
   *
   * @param string $startDate
   *  Validity start date.
   * @param string $endDate
   *  Validity end date.
   * @param boolean $valid
   *  If the date is considered valid.
   *
   * @dataProvider provideCertificateDateData
   */
  public function testExpiredMembershipCertficateIsNotReturnedForAPI($startDate, $endDate, $valid) {
    $membership = $this->createMembership();
    $this->createMembershipCertificate(
      [
        'linked_to' => [$membership['membership_type_id']],
        'statuses'  => [$membership['status_id']],
        'start_date' => $startDate,
        'end_date' => $endDate,
      ]
    );

    $contact = $membership['contact'];

    $param = ['entity' => 'membership', 'contact_id' => $contact['id']];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals($results['count'] > 0, $valid);
  }

  /**
   * Test that the api does not return expired events certificate.
   *
   * @param string $startDate
   *  Validity start date.
   * @param string $endDate
   *  Validity end date.
   * @param boolean $valid
   *  If the date is considered valid.
   *
   * @dataProvider provideCertificateDateData
   */
  public function testExpiredEventCertficateIsNotReturnedForAPI($startDate, $endDate, $valid) {
    $participant = $this->createParticipant(['contact_id' => $this->client_id]);
    $this->createEventCertificate(
      [
        'linked_to' => [$participant['event_id']],
        'statuses'  => [$participant['participant_status_id']],
        'start_date' => $startDate,
        'end_date' => $endDate,
      ]
    );

    $param = ['entity' => 'event'];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals($results['count'] > 0, $valid);
  }

  /**
   * Test that the api does not return expired cases certificate.
   *
   * @param string $startDate
   *  Validity start date.
   * @param string $endDate
   *  Validity end date.
   * @param boolean $valid
   *  If the date is considered valid.
   *
   * @dataProvider provideCertificateDateData
   */
  public function testExpiredCaseCertficateIsNotReturnedForAPI($startDate, $endDate, $valid) {
    $caseParam = [
      'client_id' => $this->client_id,
      'start_date' => $startDate,
      'end_date' => $endDate,
    ];
    $this->createCaseCertificate($caseParam);

    $param = ['entity' => 'case'];

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', $param);

    $this->assertEquals($results['count'] > 0, $valid);
  }

  /**
   * Membership ending before the certificate's Min Valid From date should not
   * appear in the API result, even when its status and type otherwise match.
   */
  public function testMembershipEndingBeforeMinValidFromDateIsExcluded() {
    $membership = $this->createMembership([
      'start_date' => $this->getDate('-2 years'),
      'end_date'   => $this->getDate('-1 year'),
    ]);
    $this->createMembershipCertificate([
      'linked_to' => [$membership['membership_type_id']],
      'statuses'  => [$membership['status_id']],
      'min_valid_from_date'    => $this->getDate('0 days'),
      'max_valid_through_date' => $this->getDate('+1 year'),
    ]);

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', [
      'entity'     => 'membership',
      'contact_id' => $membership['contact']['id'],
    ]);

    $this->assertEquals(0, $results['count']);
  }

  /**
   * Membership starting after the certificate's Max Valid Through date should
   * not appear in the API result.
   */
  public function testMembershipStartingAfterMaxValidThroughDateIsExcluded() {
    $membership = $this->createMembership([
      'start_date' => $this->getDate('+2 years'),
      'end_date'   => $this->getDate('+3 years'),
    ]);
    $this->createMembershipCertificate([
      'linked_to' => [$membership['membership_type_id']],
      'statuses'  => [$membership['status_id']],
      'min_valid_from_date'    => $this->getDate('0 days'),
      'max_valid_through_date' => $this->getDate('+1 year'),
    ]);

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', [
      'entity'     => 'membership',
      'contact_id' => $membership['contact']['id'],
    ]);

    $this->assertEquals(0, $results['count']);
  }

  /**
   * Regression test for MMMM-190.
   *
   * Contact has two memberships of the same type — one whose dates overlap
   * the certificate window and one whose dates do not. Only the overlapping
   * membership should be returned by the API, so the listing does not display
   * a stale status pulled from a long-expired duplicate membership.
   */
  public function testOnlyMembershipWithOverlappingDatesIsReturnedWhenDuplicateExists() {
    $membershipType = CRM_Certificate_Test_Fabricator_MembershipType::fabricate(['is_active' => 1]);
    $membershipStatus = CRM_Certificate_Test_Fabricator_MembershipStatus::fabricate(['is_active' => 1]);
    $contact = CRM_Certificate_Test_Fabricator_Contact::fabricate();

    $validMembership = CRM_Certificate_Test_Fabricator_Membership::fabricate([
      'contact_id'         => $contact['id'],
      'membership_type_id' => $membershipType['id'],
      'status_id'          => $membershipStatus['id'],
      'start_date'         => $this->getDate('-1 month'),
      'end_date'           => $this->getDate('+1 year'),
    ]);

    $staleMembership = CRM_Certificate_Test_Fabricator_Membership::fabricate([
      'contact_id'         => $contact['id'],
      'membership_type_id' => $membershipType['id'],
      'status_id'          => $membershipStatus['id'],
      'start_date'         => $this->getDate('-3 years'),
      'end_date'           => $this->getDate('-2 years'),
    ]);

    $this->createMembershipCertificate([
      'linked_to' => [$membershipType['id']],
      'statuses'  => [$membershipStatus['id']],
      'min_valid_from_date'    => $this->getDate('-2 months'),
      'max_valid_through_date' => $this->getDate('+2 years'),
    ]);

    $results = $this->callApiSuccess('CompuCertificate', 'getcontactcertificates', [
      'entity'     => 'membership',
      'contact_id' => $contact['id'],
    ]);

    $returnedMembershipIds = array_column($results['values'], 'membership_id');
    $this->assertContainsEquals($validMembership['id'], $returnedMembershipIds);
    $this->assertNotContainsEquals($staleMembership['id'], $returnedMembershipIds);
  }

  public function tearDown(): void {
    $this->unregisterCurrentLoggedInContactFromSession();
    parent::tearDown();
  }

}
