<?php
declare(strict_types=1);
namespace OCA\BrTop\Permission;
interface BrTopPermissionSourceInterface{
 public function memberGroupId():?string;
 public function chairGroupId():?string;
 public function deputyGroupId():?string;
 public function dpoGroupId():?string;
}
