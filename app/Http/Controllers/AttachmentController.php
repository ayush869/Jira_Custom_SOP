<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttachmentController extends Controller
{
    private const BLOCKED_MIME = '#(php|html|svg|javascript|x-msdownload|x-dosexec|x-executable|x-sharedlib|x-mach-binary|hta|x-sh$|x-shellscript|x-perl|x-cgi)#';

    private const BLOCKED = ['php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps', 'cgi', 'asp', 'aspx', 'jsp', 'jspx', 'htaccess', 'exe', 'msi', 'bat', 'cmd', 'com', 'scr', 'ps1', 'vbs', 'hta', 'dll', 'htm', 'html', 'xhtml', 'shtml', 'svg', 'svgz'];

    public function store(Request $request, Issue $issue)
    {
        $this->role($issue->project->team);
        $file = $request->validate(['file' => 'required|file|max:10240'])['file'];
        $name = $this->safeName($file->getClientOriginalName());
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $original = strtolower(basename(str_replace('\\', '/', $file->getClientOriginalName())));
        $parts = array_slice(explode('.', $original), 1);
        $mime = strtolower((string) rescue(fn () => $file->getMimeType(), 'blocked', false));
        abort_if(array_intersect([...$parts, $ext], self::BLOCKED) || $mime === 'blocked' || preg_match(self::BLOCKED_MIME, $mime), 422, 'This file type is not allowed.');
        $issue->attachments()->create([
            'user_id' => $request->user()->id,
            'name' => $name,
            'path' => $file->storeAs("attachments/{$issue->id}", Str::random(40).($ext ? ".$ext" : '')),
            'size' => $file->getSize(),
        ]);
        $issue->activities()->create(['user_id' => $request->user()->id, 'action' => 'attached', 'new_value' => $name]);

        return back()->with('success', 'File attached.');
    }

    public function show(Attachment $attachment)
    {
        $this->role($attachment->issue->project->team);

        abort_unless(Storage::exists($attachment->path), 404);

        return Storage::download($attachment->path, $attachment->name, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    public function destroy(Attachment $attachment)
    {
        $role = $this->role($attachment->issue->project->team);
        abort_unless($attachment->user_id === auth()->id() || in_array($role, ['owner', 'admin']), 403);
        $attachment->delete();

        return back()->with('success', 'Attachment removed.');
    }

    private function safeName(string $name): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F\/\\\\:*?"<>|]+/u', '_', basename(str_replace('\\', '/', $name)));
        $name = trim($name, ". \t");

        return Str::limit($name !== '' ? $name : 'file', 150, '');
    }
}
