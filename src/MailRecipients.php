<?php

namespace CbastianAraque\SimpleForms;

if (!defined('ABSPATH')) exit;

class MailRecipients
{
  public static function split(string $list): array
  {
    $addresses = [];
    foreach (explode(',', $list) as $part) {
      $address = trim($part);
      if ($address !== '') {
        $addresses[strtolower($address)] ??= $address;
      }
    }

    return array_values($addresses);
  }
}
