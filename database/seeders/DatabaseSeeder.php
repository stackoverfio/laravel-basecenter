<?php

namespace Database\Seeders;

use App\Models\Shortcut;
use App\Models\Widget;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $shortcuts = [
            ['title' => 'Home Assistant', 'url' => 'https://homeassistant.local', 'icon' => 'home', 'color' => 'teal', 'order' => 10, 'enabled' => true],
            ['title' => 'Synology', 'url' => 'https://synology.local:5001', 'icon' => 'server-stack', 'color' => 'blue', 'order' => 20, 'enabled' => true],
            ['title' => 'Proxmox', 'url' => 'https://proxmox.local:8006', 'icon' => 'cpu-chip', 'color' => 'orange', 'order' => 30, 'enabled' => true],
            ['title' => 'Nginx Proxy Manager', 'url' => 'https://npm.local', 'icon' => 'shield-check', 'color' => 'violet', 'order' => 40, 'enabled' => true],
            ['title' => 'Portainer', 'url' => 'https://portainer.local', 'icon' => 'squares-2x2', 'color' => 'sky', 'order' => 50, 'enabled' => true],
            ['title' => 'Grafana', 'url' => 'https://grafana.local', 'icon' => 'chart-bar', 'color' => 'emerald', 'order' => 60, 'enabled' => true],
        ];

        foreach ($shortcuts as $shortcut) {
            Shortcut::query()->updateOrCreate(
                ['title' => $shortcut['title']],
                $shortcut,
            );
        }

        $widgets = [
            ['key' => 'cpu_load', 'title' => 'CPU Load', 'type' => 'json', 'endpoint_url' => 'https://example.com/api/cpu', 'refresh_seconds' => 20, 'order' => 10, 'enabled' => true],
            ['key' => 'synology_status', 'title' => 'Synology Status', 'type' => 'json', 'endpoint_url' => 'https://example.com/api/synology', 'refresh_seconds' => 30, 'order' => 20, 'enabled' => true],
            ['key' => 'temperature', 'title' => 'Temperature', 'type' => 'json', 'endpoint_url' => 'https://example.com/api/temp', 'refresh_seconds' => 25, 'order' => 30, 'enabled' => true],
        ];

        foreach ($widgets as $widget) {
            Widget::query()->updateOrCreate(
                ['key' => $widget['key']],
                $widget,
            );
        }
    }
}
