<?php

declare(strict_types=1);

namespace Tests;

use Foxdeli\ApiPhpSdk\Model\Carrier;
use Foxdeli\ApiPhpSdk\Model\ParcelTracking;
use Foxdeli\ApiPhpSdk\Model\ParcelTrackingConfigRequest;
use Foxdeli\ApiPhpSdk\ObjectSerializer;
use PHPUnit\Framework\TestCase;

final class ObjectSerializerEnumTest extends TestCase
{
    public function testKnownEnumValueInResponseIsRead(): void
    {
        $tracking = $this->deserializeTracking('PPL');

        $this->assertSame(Carrier::PPL, $tracking->getCarrier());
    }

    public function testEnumValueUnknownToSdkInResponseIsKept(): void
    {
        // A carrier the API may add after this SDK was generated
        $tracking = $this->deserializeTracking('SOME_FUTURE_CARRIER');

        $this->assertSame('SOME_FUTURE_CARRIER', $tracking->getCarrier());
        $this->assertSame('1234567890', $tracking->getNumber());
    }

    public function testResponseWithUnknownEnumValueCanBeSerializedAgain(): void
    {
        // e.g. for logging or caching a response
        $tracking = $this->deserializeTracking('SOME_FUTURE_CARRIER');

        $this->assertSame(
            ['carrier' => 'SOME_FUTURE_CARRIER', 'number' => '1234567890'],
            json_decode((string) json_encode($tracking), true)
        );
        $this->assertSame(
            ['carrier' => 'SOME_FUTURE_CARRIER', 'number' => '1234567890'],
            json_decode((string) $tracking, true)
        );
    }

    public function testEnumValueUnknownToSdkIsStillRejectedInRequest(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid value for enum '\\Foxdeli\\ApiPhpSdk\\Model\\Carrier'");

        ObjectSerializer::sanitizeForRequest(
            (new ParcelTrackingConfigRequest())->setCarrier('SOME_FUTURE_CARRIER')->setNumber('1234567890')
        );
    }

    public function testJsonEncodeWorksWithTheInstalledGuzzle(): void
    {
        $body = ObjectSerializer::jsonEncode(ObjectSerializer::sanitizeForSerialization(
            (new ParcelTrackingConfigRequest())->setCarrier(Carrier::PPL)->setNumber('40 12"3')
        ));

        $this->assertSame(['carrier' => 'PPL', 'number' => '40 12"3'], json_decode($body, true));
    }

    private function deserializeTracking(string $carrier): ParcelTracking
    {
        $tracking = ObjectSerializer::deserialize(
            json_decode((string) json_encode(['carrier' => $carrier, 'number' => '1234567890'])),
            '\Foxdeli\ApiPhpSdk\Model\ParcelTracking'
        );
        $this->assertInstanceOf(ParcelTracking::class, $tracking);

        return $tracking;
    }
}
