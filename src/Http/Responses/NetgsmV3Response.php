<?php

namespace BahriCanli\Netgsm\Http\Responses;

/**
 * Response of the Netgsm SMS API v3.
 *
 * Mirrors the older responses: statusCode() is "00" when at least one
 * recipient was accepted, otherwise the API error code (for example
 * REJECTED_HEADER, INVALID_RECIPIENT, invalid_refresh_token).
 */
class NetgsmV3Response implements NetgsmResponseInterface
{
    private $statusCode;
    private $message;
    private $jobId;
    private $accepted = 0;
    private $rejected = 0;

    /**
     * @param int|null    $httpStatus
     * @param array       $json         The decoded body.
     * @param string|null $message      Overrides the message of the body.
     * @param string|null $code         Overrides the error code.
     */
    public function __construct($httpStatus, array $json, $message = null, $code = null)
    {
        $this->jobId = isset($json['jobId']) ? $json['jobId'] : null;
        $this->accepted = isset($json['accepted']) ? (int) $json['accepted'] : 0;
        $this->rejected = isset($json['rejected']) ? (int) $json['rejected'] : 0;

        $success = $httpStatus !== null && $httpStatus >= 200 && $httpStatus < 300 && $this->accepted > 0;

        if ($success) {
            $this->statusCode = '00';
            $this->message = $this->rejected > 0 ? $this->rejectedReason($json) : null;

            return;
        }

        if ($code === null) {
            $code = isset($json['code']) ? $json['code'] : null;
        }

        if ($code === null && isset($json['rejectedItems'][0]['reason'])) {
            $code = $json['rejectedItems'][0]['reason'];
        }

        $this->statusCode = (string) ($code ?: ($httpStatus ?: 'error'));
        $this->message = $message
            ?: (isset($json['message']) ? $json['message'] : (isset($json['detail']) ? $json['detail'] : null));
    }

    public function isSuccessful()
    {
        return $this->statusCode === '00';
    }

    public function message()
    {
        return $this->message;
    }

    public function statusCode()
    {
        return $this->statusCode;
    }

    public function status()
    {
        return $this->isSuccessful() ? 'Basarili' : trim($this->statusCode.' '.$this->message);
    }

    /**
     * The job identifier, usable with the report endpoint.
     *
     * @return string|null
     */
    public function jobId()
    {
        return $this->jobId;
    }

    /**
     * Alias of jobId(), for parity with the XML response.
     *
     * @return string|null
     */
    public function groupId()
    {
        return $this->jobId;
    }

    public function accepted()
    {
        return $this->accepted;
    }

    public function rejected()
    {
        return $this->rejected;
    }

    private function rejectedReason(array $json)
    {
        return isset($json['rejectedItems'][0]['reason']) ? $json['rejectedItems'][0]['reason'] : null;
    }
}
