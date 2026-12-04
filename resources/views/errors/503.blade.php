@extends('errors.layout', [
  'code' => 503,
  'heading' => 'We will be right back.',
  'text' => 'The website is being updated. Please try again in a few minutes.',
  'retry' => true,
])
