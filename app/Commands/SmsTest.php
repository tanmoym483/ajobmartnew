<?php

namespace App\Commands;

use App\Libraries\SMSGatewayHub;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SmsTest extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'sms:test';
    protected $description = 'Send a test OTP SMS to a mobile number.';

    public function run(array $params)
    {
        $mobile = $params[0] ?? CLI::prompt('Mobile number');
        $result = (new SMSGatewayHub())->sendOtp($mobile, '123456');

        CLI::write(print_r($result, true));
    }
}