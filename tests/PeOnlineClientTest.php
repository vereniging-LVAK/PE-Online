<?php

use PeOnline\AttendanceRequest;
use PeOnline\PeOnlineClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../vendor/autoload.php';

class PeOnlineClientTest extends TestCase
{
    public function testSubmitAttendancesGroupsRequestsByOrgId(): void
    {
        $history = [];
        $responses = new MockHandler([
            new Response(200, [], '<Summary><Results><rejected_rows>0</rejected_rows><accepted_rows>1</accepted_rows><total_rows>1</total_rows></Results></Summary>'),
            new Response(200, [], '<Summary><Results><rejected_rows>0</rejected_rows><accepted_rows>1</accepted_rows><total_rows>1</total_rows></Results></Summary>'),
        ]);
        $handler = HandlerStack::create($responses);
        $handler->push(Middleware::history($history));

        $client = new PeOnlineClient('https://example.test', 'user', 'key');
        $httpClient = new \ReflectionProperty(PeOnlineClient::class, 'httpClient');
        $httpClient->setAccessible(true);
        $httpClient->setValue($client, new Client(['handler' => $handler]));

        $results = $client->submitAttendancesXml([
            new AttendanceRequest(19, null, 9471, null, null, null, '39054148101'),
            new AttendanceRequest(20, null, 8001, null, null, null, '59059671101'),
        ]);

        self::assertSame([19, 20], array_keys($results));
        self::assertCount(2, $history);

        foreach ([19, 20] as $index => $orgID) {
            parse_str((string)$history[$index]['request']->getBody(), $form);
            $document = new \DOMDocument();
            self::assertTrue($document->loadXML($form['sXML']));
            self::assertSame(
                (string)$orgID,
                $document->getElementsByTagName('orgID')->item(0)->textContent
            );
            self::assertSame(1, $document->getElementsByTagName('Attendance')->length);
        }
    }

    public function testBuildEntryXmlIncludesMultipleAttendanceElements(): void
    {
        $client = new PeOnlineClient('https://example.test', 'user', 'key');
        $requests = [
            new AttendanceRequest(19, null, 9471, null, null, null, '39054148101', null, 'Module_A'),
            new AttendanceRequest(19, '2008-06-08', 8001, null, null, null, '59059671101'),
        ];

        $method = new \ReflectionMethod(PeOnlineClient::class, 'buildEntryXml');
        $method->setAccessible(true);
        $xml = $method->invoke($client, $requests, 'user', 'key');

        $document = new \DOMDocument();
        self::assertTrue($document->loadXML($xml));
        self::assertSame(1, $document->getElementsByTagName('Settings')->length);
        self::assertSame(2, $document->getElementsByTagName('Attendance')->length);
        $personIds = $document->getElementsByTagName('externalPersonID');
        self::assertSame('39054148101', $personIds->item(0)->textContent);
        self::assertSame('59059671101', $personIds->item(1)->textContent);
    }
}
