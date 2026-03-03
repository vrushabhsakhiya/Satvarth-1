<?php
/**
 * Simple SMTP Mailer Class
 * Sends emails via SMTP (Gmail/Outlook) without external dependencies
 * Properly reads SMTP responses for reliable delivery
 */
class SimpleMailer {
    private $host;
    private $port;
    private $user;
    private $pass;
    private $encryption;
    private $fromEmail;
    private $fromName;

    public function __construct($config) {
        $this->host = $config['host'] ?? '';
        $this->port = $config['port'] ?? 587;
        $this->user = $config['user'] ?? '';
        $this->pass = $config['pass'] ?? '';
        $this->encryption = $config['encryption'] ?? 'tls';
        $this->fromEmail = $config['from_email'] ?? $this->user;
        $this->fromName = $config['from_name'] ?? 'Satvarth Admin';
    }

    public function send($to, $subject, $message, $isHtml = false) {
        // If SMTP isn't configured, fall back to PHP mail()
        if (empty($this->host) || empty($this->user)) {
            $headers = "From: " . $this->fromName . " <" . $this->fromEmail . ">\r\n";
            $headers .= "Reply-To: " . $this->fromEmail . "\r\n";
            if ($isHtml) {
                $headers .= "MIME-Version: 1.0\r\n";
                $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            }
            return @mail($to, $subject, $message, $headers);
        }

        // --- Full SMTP implementation with proper response handling ---
        try {
            $transport = ($this->encryption === 'ssl') ? "ssl://" : "";
            $socket = @fsockopen($transport . $this->host, $this->port, $errno, $errstr, 15);
            
            if (!$socket) {
                error_log("SMTP Connection Error: $errstr ($errno)");
                return @mail($to, $subject, $message, "From: " . $this->fromEmail);
            }

            // Set timeout for reading
            stream_set_timeout($socket, 10);

            // Read server greeting
            $this->readResponse($socket, 220);

            // EHLO
            $this->sendCommand($socket, "EHLO " . gethostname(), 250);

            // STARTTLS if needed
            if ($this->encryption === 'tls') {
                $this->sendCommand($socket, "STARTTLS", 220);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT)) {
                    fclose($socket);
                    error_log("SMTP TLS handshake failed");
                    return @mail($to, $subject, $message, "From: " . $this->fromEmail);
                }
                // Re-identify after TLS
                $this->sendCommand($socket, "EHLO " . gethostname(), 250);
            }

            // AUTH LOGIN
            $this->sendCommand($socket, "AUTH LOGIN", 334);
            $this->sendCommand($socket, base64_encode($this->user), 334);
            $this->sendCommand($socket, base64_encode($this->pass), 235);

            // MAIL FROM
            $this->sendCommand($socket, "MAIL FROM: <" . $this->user . ">", 250);

            // RCPT TO
            $this->sendCommand($socket, "RCPT TO: <" . $to . ">", 250);

            // DATA
            $this->sendCommand($socket, "DATA", 354);

            // Build email headers and body
            $data = "To: $to\r\n";
            $data .= "From: " . $this->fromName . " <" . $this->fromEmail . ">\r\n";
            $data .= "Subject: $subject\r\n";
            $data .= "Date: " . date('r') . "\r\n";
            if ($isHtml) {
                $data .= "MIME-Version: 1.0\r\n";
                $data .= "Content-Type: text/html; charset=UTF-8\r\n";
            } else {
                $data .= "Content-Type: text/plain; charset=UTF-8\r\n";
            }
            $data .= "\r\n";
            $data .= $message . "\r\n.\r\n";

            $this->sendCommand($socket, $data, 250);

            // QUIT
            fwrite($socket, "QUIT\r\n");
            fclose($socket);

            return true;

        } catch (Exception $e) {
            error_log("SMTP Error: " . $e->getMessage());
            if (isset($socket) && is_resource($socket)) {
                fclose($socket);
            }
            // Final fallback
            return @mail($to, $subject, $message, "From: " . $this->fromEmail);
        }
    }

    private function sendCommand($socket, $command, $expectedCode) {
        fwrite($socket, $command . "\r\n");
        return $this->readResponse($socket, $expectedCode);
    }

    private function readResponse($socket, $expectedCode) {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            // Multi-line responses have a dash after the code, single line has a space
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }

        $code = (int)substr($response, 0, 3);
        if ($code !== $expectedCode) {
            throw new Exception("SMTP Error: Expected $expectedCode, got $code. Response: $response");
        }

        return $response;
    }
}
