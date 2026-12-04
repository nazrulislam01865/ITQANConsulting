@extends('errors.layout', [
  'code' => 429,
  'heading' => 'Too many requests.',
  'text' => 'Please wait a minute and try again.',
  'retry' => true,
])
