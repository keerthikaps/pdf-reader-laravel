<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Smalot\PdfParser\Parser;

class PdfController extends Controller
{

    public function pdf_reader(Request $request)
    {
        try {
            $request->validate([
                'resume' => 'required|mimes:pdf|max:2048',
            ]);

            $file = $request->file('resume');
            $mimeType = $file->getMimeType();

            if ($mimeType !== 'application/pdf') {
                return response()->json(['error' => 'Invalid file type'], 400);
            }

            $path = $file->store('resumes');
            $pdfPath = storage_path('app/' . $path);

            if (!file_exists($pdfPath) || !is_readable($pdfPath)) {
                return response()->json(['error' => 'File not found or not readable'], 400);
            }

            // $parser = new Parser();
            // $pdf = $parser->parseFile($pdfPath);
            // $text = $pdf->getText();
            $text = $this->extractTextFromPDF($pdfPath);
            $text = $this->preprocessText($text);

            $name = $this->extractName($text);
            $title = $this->extractTitle($text);
            $email = $this->extractEmail($text);
            $mobile = $this->extractMobileNumber($text);

            return response()->json([
                'name' => $name,
                // 'title' => $title,
                'email' => $email,
                'mobile' => $mobile,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    private function preprocessText($text)
    {
        $text = preg_replace('/Navigation:\s*.*?$/ms', '', $text);
        $text = preg_replace('/Sidebar:\s*.*?$/ms', '', $text);
        
        return $text;
    }

    private function extractTextFromPDF($pdfPath)
    {
        $text = shell_exec("pdftotext -layout {$pdfPath} -");
        return $text;
    }

    
    private function extractName($text) {
    
        $lines = array_filter(array_map('trim', explode("\n", $text)));
        $text = array_slice($lines, 0, 3);
    
        $pattern = '/\b(?:CURRICULUM VITAE|PROJECTS|Email|Phone(?:\snumber)?|PHONE(?:\snumber)?|E-mail|Resume|Hello|CLASSCHART|Engineer|Manager|Developer|Specialist|Consultant|Analyst|Coordinator|Director|Lead|Officer|Administrator|Designer|Associate|Representative|Architect|Trainer|Programmer|Technician|Consultant|Executive|[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}|(?:\+91\s?)?\d{10})\b/i';
    
        foreach ($text as $sections) {
            if (!preg_match($pattern, $sections, $matches)) {
                return $this->parseName($sections);
            }
        }
    
        return null;
    }
    
    private function parseName($line) {
        $namingPart = explode(' ', $line, 2);
        if (count($namingPart) === 2) {
            $firstName = trim($namingPart[0]);
            $lastName = trim(preg_replace('/\s.*$/', '', str_replace('.', '', $namingPart[1])));
        } else {
            $firstName = $namingPart[0];
            $lastName = '';
        }
        return [
            'first_name' => $firstName,
            'last_name' => $lastName
        ];
    }

    private function extractTitle($text)
    {
        $pattern = '/\b(?:[A-Z][a-z]+(?:\s[A-Z][a-z]+)*\s(?:Engineer|Manager|Developer|Specialist|Consultant|Analyst|Coordinator|Director|Lead|Officer|Administrator|Designer|Associate|Representative|Architect|Trainer|Programmer|Technician|Consultant|Executive))\b/';

        if (preg_match($pattern, $text, $matches)) {
            return $matches[0];
        }

        return null;
    }

    private function extractMobileNumber($text)
    {
        $pattern = '/\+?\d{1,4}[ -]?\(?\d{1,5}\)?[ -]?\d{1,5}[ -]?\d{1,5}[ -]?\d{1,5}/';

        if (preg_match_all($pattern, $text, $matches)) {
            $phoneNumbers = array_map(function($number) {
                return preg_replace('/[^\d+]/', '', $number);
            }, $matches[0]);

            $phoneNumbers = array_filter($phoneNumbers, function($number) {
                return strlen($number) >= 10 && preg_match('/^\+?\d{10,}$/', $number);
            });

            return implode(', ', $phoneNumbers);
        }

        return null;
    }

    private function extractEmail($text)
    {
        $pattern = '/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/';

        if (preg_match($pattern, $text, $matches)) {
            return $matches[0];
        }
        
        return null;
    }
}
