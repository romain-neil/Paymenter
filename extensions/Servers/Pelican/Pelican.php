<?php

namespace Paymenter\Extensions\Servers\Pelican;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Server;
use App\Models\Product;
use App\Models\Service;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

#[ExtensionMeta(
    name: 'Pelican',
    description: 'A server extension for Pelican Panel.',
    version: '1.0.0',
    author: 'Paymenter',
    url: 'https://paymenter.org',
    icon: 'https://pelican.dev/logo.png'
)]
class Pelican extends Server
{
    public function getConfig($values = []): array
    {
        return [
            [
                'name' => 'host',
                'label' => 'Pelican URL',
                'type' => 'text',
                'description' => 'Pelican URL',
                'required' => true,
                'validation' => 'url',
            ],
            [
                'name' => 'api_key',
                'label' => 'Pelican API Key',
                'type' => 'text',
                'description' => 'Pelican API Key',
                'required' => true,
                'encrypted' => true,
            ],
        ];
    }

    public function testConfig(): bool|string
    {
        try {
            $this->request('/nodes', 'GET');
        } catch (Exception $e) {
            return $e->getMessage();
        }

        return true;
    }

    /**
     * @throws Exception
     */
    public function request($url, $method = 'get', $data = []): array
    {
        // Trim any leading slashes from the base url and add the path URL to it
        $req_url = rtrim($this->config('host'), '/') . '/api/application' . $url;
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $this->config('api_key'),
            'Accept' => 'application/json',
        ])->$method($req_url, $data);

        if (!$response->successful()) {
            throw new Exception($response->json()['errors'][0]['detail'] ?? $response->json()['message'] ?? 'An error occurred');
        }

        return $response->json() ?? [];
    }

    public function getCheckoutConfig(Product $product, array $values = [], array $settings = []): array
    {
        return [
            [
                'name' => 'servername',
                'label' => 'Server Name',
                'type' => 'text',
                'description' => 'The name of your server.',
                'required' => true,
            ],
        ];
    }

    /**
     * @throws Exception
     */
    public function getProductConfig($values = []): array
    {
        $nodes = $this->request('/nodes')['data'] ?? [];
        $nodeList = [];
        foreach ($nodes as $node) {
            $nodeList[$node['attributes']['id']] = $node['attributes']['name'];
        }

        $eggs = $this->request('/eggs')['data'] ?? [];
        $eggList = [];
        foreach ($eggs as $egg) {
            $eggList[$egg['attributes']['id']] = $egg['attributes']['name'];
        }

        return [
            [
                'name' => 'node',
                'label' => 'Node',
                'type' => 'select',
                'description' => 'Fill in to install the server on a specific node',
                'options' => $nodeList,
            ],
            [
                'name' => 'egg_id',
                'label' => 'Egg ID',
                'type' => 'select',
                'options' => $eggList,
                'required' => true,
            ],
            [
                'name' => 'memory',
                'label' => 'Memory',
                'type' => 'number',
                'suffix' => 'MiB',
                'required' => true,
                'validation' => 'numeric',
                'min_value' => 0,
                'description' => 'Set to 0 for unlimited',
            ],
            [
                'name' => 'swap',
                'label' => 'Swap',
                'type' => 'number',
                'min_value' => -1,
                'suffix' => 'MiB',
                'required' => true,
                'description' => 'Set to -1 for unlimited, or to 0 to disable swap',
            ],
            [
                'name' => 'disk',
                'label' => 'Disk',
                'type' => 'number',
                'suffix' => 'MiB',
                'required' => true,
                'min_value' => 0,
                'description' => 'Set to 0 for unlimited',
            ],
            [
                'name' => 'io',
                'label' => 'IO Weight',
                'type' => 'number',
                'required' => true,
                'default' => 500,
                'min_value' => 10,
                'max_value' => 1000,
                'description' => 'The IO Weight is the priority given to this server for disk access.',
            ],
            [
                'name' => 'cpu',
                'label' => 'CPU Limit',
                'type' => 'number',
                'required' => true,
                'min_value' => 0,
                'suffix' => '%',
                'description' => 'Set to 0 for unlimited',
            ],
            [
                'name' => 'cpu_pinning',
                'label' => 'CPU Pinning',
                'type' => 'text',
                'description' => 'Leave empty for no pinning. Used to specify what threads should be used. Example: 0,2-4,5,6',
                'validation' => 'nullable|regex:/^[0-9]+(?:-[0-9]+)?(?:,[0-9]+(?:-[0-9]+)?)*$/',
            ],
            [
                'name' => 'databases',
                'label' => 'Databases',
                'type' => 'number',
                'required' => true,
                'min_value' => 0,
            ],
            [
                'name' => 'backups',
                'label' => 'Backups',
                'type' => 'number',
                'required' => true,
                'min_value' => 0,
            ],
            [
                'name' => 'additional_allocations',
                'label' => 'Additional Allocations',
                'type' => 'number',
                'required' => true,
                'min_value' => 0,
            ],
            [
                'name' => 'port_array',
                'label' => 'Port Array',
                'type' => 'text',
                'description' => 'Used to assign ports to egg variables.',
                'live' => true,
                'validation' => 'json',
            ],
            [
                'name' => 'port_range',
                'label' => 'Port ranges',
                'type' => 'tags',
                'description' => '',
                'database_type' => 'array',
                'required' => false,
            ],
            [
                'name' => 'dedicated_ip',
                'label' => 'Dedicated IP',
                'description' => 'Assigns the server an allocation whose IP is not being used by any other server.',
                'type' => 'checkbox',
            ],
            [
                'name' => 'skip_scripts',
                'label' => 'Skip Egg Install Script',
                'description' => 'If the selected Egg has an install script attached to it, the script will run during the install. If you would like to skip this step, check this box.',
                'type' => 'checkbox',
            ],
            [
                'name' => 'start_on_completion',
                'label' => 'Start on completion',
                'description' => 'Start server automatically after installation.',
                'type' => 'checkbox',
            ],
            [
                'name' => 'oom_killer',
                'label' => 'Enable OOM Killer',
                'description' => 'Terminates the server if it breaches the memory limits. Enabling OOM killer may cause server processes to exit unexpectedly.',
                'type' => 'checkbox',
            ],
        ];
    }

    /**
     * @throws Exception
     */
    private function generateDeploymentData($settings, $environment): array
    {
        if (!isset($settings['port_array']) || $settings['port_array'] === '') {
            if (isset($settings['node']) && $settings['node'] !== '') {
                // Only get one allocation from the node
                $nodes = $this->request('/nodes/deployable', 'get', [
                    'memory' => $settings['memory'],
                    'disk' => $settings['disk'],
                    'include' => ['allocations'],
                ]);
                $nodes = collect($nodes['data']);
                $nodes_by_id = $nodes->mapWithKeys(fn ($node) => [$node['attributes']['id'] => $node['attributes']]);

                if (!$nodes_by_id->has($settings['node'])) {
                    throw new Exception('Node is not suitable for deployment.');
                }
                $node = $nodes_by_id->get($settings['node']);

                // Pelican's /nodes/deployable might not return allocations in relationships like Pterodactyl if not requested.
                // Let's assume for now it might, or if not, we'd need a separate request.
                // Based on Pterodactyl.php's usage, it expects $node['relationships']['allocations']['data']
                $availablePorts = isset($node['relationships']['allocations']['data'])
                    ? collect($node['relationships']['allocations']['data'])
                    : collect($this->request('/nodes/' . $node['id'] . '/allocations')['data'] ?? []);

                $availablePorts = $availablePorts
                    ->filter(fn ($port) => !($port['attributes']['assigned'] ?? $port['attributes']['server_id']))
                    ->map(
                        fn ($port) => [
                            'port' => $port['attributes']['port'],
                            'id' => $port['attributes']['id'],
                        ]
                    );
                if ($availablePorts->isEmpty()) {
                    throw new Exception('No available allocations found on the selected node.');
                }
                $allocation = $availablePorts->first();
                $environment['SERVER_PORT'] = $allocation['port'];

                // Return the allocation id for the SERVER_PORT
                return [
                    'auto_deploy' => false,
                    'environment' => $environment,
                    'allocations_needed' => 1,
                    'allocation' => [
                        'default' => $allocation['id'],
                        'additional' => [],
                    ],
                ];
            }

            return [
                'auto_deploy' => true,
                'environment' => $environment,
                'allocations_needed' => 1,
            ];
        }

        try {
            // Example: {"SERVER_PORT": 7777, "NONE": [7778, 7779], "QUERY_PORT": 2701, "RCON_PORT": 27020}
            $port_array = json_decode($settings['port_array'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('JSON decode error: ' . json_last_error_msg());
            }
        } catch (Exception $e) {
            throw new Exception('Invalid JSON in port array');
        }

        if (!is_array($port_array)) {
            throw new Exception('Port array must be an array');
        }

        $nodes = $this->request('/nodes/deployable', 'get', [
            'memory' => $settings['memory'],
            'disk' => $settings['disk'],
            'include' => ['allocations'],
        ]);
        $nodes = collect($nodes['data']);
        $nodes_by_id = $nodes->mapWithKeys(fn ($node) => [$node['attributes']['id'] => $node['attributes']]);

        if (isset($settings['node']) && $settings['node'] !== '') {
            // If the product's node id is not in the deployable nodes array, throw error.
            if (!$nodes_by_id->has($settings['node'])) {
                throw new Exception('Node is not suitable for deployment.');
            }

            $node = $nodes_by_id->get($settings['node']);
            $availablePorts = isset($node['relationships']['allocations']['data'])
                ? collect($node['relationships']['allocations']['data'])
                : collect($this->request('/nodes/' . $node['id'] . '/allocations')['data'] ?? []);

            $availablePorts = $availablePorts
                ->filter(fn ($port) => !($port['attributes']['assigned'] ?? $port['attributes']['server_id']))
                ->map(
                    fn ($port) => [
                        'port' => $port['attributes']['port'],
                        'id' => $port['attributes']['id'],
                    ]
                );

            $free_allocations_needed = 0;
            foreach ($port_array as $key => $value) {
                $free_allocations_needed += is_array($value) ? count($value) : 1;
            }

            if (count($availablePorts) < $free_allocations_needed) {
                throw new Exception("Not enough allocations found for deployment. Found: {$availablePorts->count()}, Required: {$free_allocations_needed}");
            }
        } else {
            foreach ($nodes as $index => $node) {
                $node_attributes = $node['attributes'];
                $availablePorts = isset($node['relationships']['allocations']['data'])
                    ? collect($node['relationships']['allocations']['data'])
                    : collect($this->request('/nodes/' . $node_attributes['id'] . '/allocations')['data'] ?? []);

                $availablePorts = $availablePorts
                    ->filter(fn ($port) => !($port['attributes']['assigned'] ?? $port['attributes']['server_id']))
                    ->map(
                        fn ($port) => [
                            'port' => $port['attributes']['port'],
                            'id' => $port['attributes']['id'],
                        ]
                    );

                $free_allocations_needed = 0;
                foreach ($port_array as $key => $value) {
                    $free_allocations_needed += is_array($value) ? count($value) : 1;
                }

                if (count($availablePorts) < $free_allocations_needed) {
                    // If this was last viable node, throw error
                    if ($index == $nodes->count() - 1) {
                        throw new Exception('No nodes with suitable allocations found for deployment');
                    }

                    // Else move onto next viable node
                    continue;
                }
                break;
            }
        }

        $allocations = [];
        foreach ($port_array as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $port) {
                    $allocation = $availablePorts->where('port', $port)->first();
                    if (!$allocation) {
                        // try to assign a higher port, if that fails try a random port
                        $allocation = $availablePorts->where('port', '>', $port)->first();
                        if (!$allocation) {
                            $allocation = $availablePorts->random();
                        }
                        if (!$allocation) {
                            throw new Exception('Could not find a port to assign');
                        }
                    }
                    $allocations[$key][] = $allocation;

                    // Remove the port from the available ports
                    $availablePorts = $availablePorts->reject(function ($port) use ($allocation) {
                        return $port['id'] == $allocation['id'];
                    });
                }
            } else {
                $allocation = $availablePorts->where('port', $value)->first();
                if (!$allocation) {
                    // try to assign a higher port, if that fails try a random port
                    $allocation = $availablePorts->where('port', '>', $value)->first();
                    if (!$allocation) {
                        $allocation = $availablePorts->random();
                    }
                    if (!$allocation) {
                        throw new Exception('Could not find a port to assign');
                    }
                }
                $allocations[$key] = $allocation;

                // Remove the port from the available ports
                $availablePorts = $availablePorts->reject(function ($port) use ($allocation) {
                    return $port['id'] == $allocation['id'];
                });
            }
        }

        $allocationIds = [];

        foreach ($allocations as $key => $value) {
            // Assign the allocations to the environment
            if ($key !== 'NONE') {
                if (isset($environment[$key])) {
                    $environment[$key] = $value['port'];
                }
            }

            // Set allocations to a array with only the ids
            if ($key !== 'SERVER_PORT') {
                if (is_array($value) && isset($value[0])) {
                    foreach ($value as $v) {
                        $allocationIds[] = $v['id'];
                    }
                } else {
                    $allocationIds[] = $value['id'];
                }
            }
        }

        return [
            'auto_deploy' => false,
            'allocations_needed' => $free_allocations_needed,
            'environment' => $environment,
            'allocation' => [
                'default' => $allocations['SERVER_PORT']['id'],
                'additional' => $allocationIds,
            ],
        ];
    }

    /**
     * @throws Exception
     */
    public function createServer(Service $service, $settings, $properties): array
    {
        if ($this->getServer($service->id, failIfNotFound: false)) {
            throw new Exception('Server already exists');
        }
        // Smash the properties into the settings
        $settings = array_merge($settings, $properties);

        $eggData = $this->request('/eggs/' . $settings['egg_id'], data: ['include' => 'variables'])['attributes'] ?? [];
        if (!isset($eggData['id'])) {
            throw new Exception('Could not fetch egg data for egg id ' . $settings['egg_id'] . '. Please check the egg ID and try again.');
        }

        $environment = [];
        foreach ($eggData['variables'] as $variable) {
            $environment[$variable['env_variable']] = $settings[$variable['env_variable']] ?? $variable['default_value'];
        }

        $orderUser = $service->user;
        // Get the user id if one already exists...
        $users = $this->request('/users', 'get', ['filter' => ['email' => $orderUser->email]])['data'] ?? [];
        $user = $users[0]['attributes']['id'] ?? null;

        // Otherwise create a new user
        if (!$user) {
            $user = $this->request('/users', 'post', [
                'email' => $orderUser->email,
                'username' => (preg_replace('/[^a-zA-Z0-9]/', '', strtolower(Str::transliterate($orderUser->name))) ?? Str::random(8)) . '_' . Str::random(4),
                'first_name' => $orderUser->first_name ?? '',
                'last_name' => $orderUser->last_name ?? '',
            ])['attributes']['id'];
        }

        $deploymentData = $this->generateDeploymentData($settings, $environment);

        $serverCreationData = [
            'external_id' => (string) $service->id,
            'name' => $settings['servername'] ?? $service->product->name . ' #' . $service->id,
            'user' => (int) $user,
            'egg' => (int) $settings['egg_id'],
            'docker_image' => $settings['docker_image'] ?? $eggData['docker_image'],
            'startup' => $settings['startup'] ?? $eggData['startup'],
            'environment' => $deploymentData['environment'],
            'skip_scripts' => $settings['skip_scripts'] ?? false,
            'oom_killer' => $settings['oom_killer'] ?? false,
            'start_on_completion' => $settings['start_on_completion'] ?? false,
            'limits' => [
                'memory' => (int) $settings['memory'],
                'swap' => (int) $settings['swap'],
                'disk' => (int) $settings['disk'],
                'io' => (int) $settings['io'],
                'threads' => $settings['cpu_pinning'] ?? null,
                'cpu' => (int) $settings['cpu'],
            ],
            'feature_limits' => [
                'databases' => (int) $settings['databases'],
                'allocations' => $deploymentData['allocations_needed'] + (int) ($settings['additional_allocations'] ?? 0),
                'backups' => (int) $settings['backups'],
            ],
        ];

        if ($deploymentData['auto_deploy']) {
            $serverCreationData['deploy'] = [
                'tags' => [], // Tags could be implemented later if added to config
                'dedicated_ip' => $settings['dedicated_ip'] ?? false,
                'port_range' => $settings['port_range'] ?? [],
            ];
        } else {
            $serverCreationData['allocation'] = $deploymentData['allocation'];
        }

        $server = $this->request('/servers', 'post', $serverCreationData);

        return [
            'server' => $server['id'],
            'link' => $this->config('host') . '/server/' . $server['uuid'],
        ];
    }

    /**
     * @throws Exception
     */
    private function getServer($id, $failIfNotFound = true)
    {
        try {
            $response = $this->request('/servers/external/' . $id);
        } catch (Exception $e) {
            if ($failIfNotFound) {
                throw new Exception('Server not found');
            } else {
                return false;
            }
        }

        return $response['id'] ?? false;
    }

    /**
     * @throws Exception
     */
    public function suspendServer(Service $service, $settings, $properties): true
    {
        $server = $this->getServer($service->id);

        $this->request('/servers/' . $server . '/suspend', 'post');

        return true;
    }

    /**
     * @throws Exception
     */
    public function unsuspendServer(Service $service, $settings, $properties): true
    {
        $server = $this->getServer($service->id);

        $this->request('/servers/' . $server . '/unsuspend', 'post');

        return true;
    }

    /**
     * @throws Exception
     */
    public function terminateServer(Service $service, $settings, $properties): true
    {
        $server = $this->getServer($service->id);

        $this->request('/servers/' . $server, 'delete');

        return true;
    }

    /**
     * @throws Exception
     */
    public function upgradeServer(Service $service, $settings, $properties): true
    {
        $server = $this->request('/servers/external/' . $service->id)['data'] ?? [];

        $settings = array_merge($settings, $properties);

        $updateServerData = [
            'limits' => [
                'memory' => (int) $settings['memory'],
                'swap' => (int) $settings['swap'],
                'disk' => (int) $settings['disk'],
                'io' => (int) $settings['io'],
                'threads' => $settings['cpu_pinning'] ?? null,
                'cpu' => (int) $settings['cpu'],
            ],
            'feature_limits' => [
                'databases' => (int) $settings['databases'],
                'allocations' => (int) ($settings['allocation_count'] ?? 1),
                'backups' => (int) $settings['backups'],
            ],
        ];

        $this->request('/servers/' . $server['id'] . '/build', 'patch', $updateServerData);

        $eggData = $this->request('/eggs/' . $settings['egg_id'], data: ['include' => 'variables'])['attributes'] ?? [];

        if (!isset($eggData['id'])) {
            throw new Exception('Could not fetch egg data');
        }

        $environment = [];

        foreach ($eggData['variables'] as $variable) {
            // Check if variable has been set on server
            if (isset($server['environment'][$variable['env_variable']])) {
                $environment[$variable['env_variable']] = $server['environment'][$variable['env_variable']];
            } else {
                $environment[$variable['env_variable']] = $settings[$variable['env_variable']] ?? $variable['default_value'];
            }
        }

        $updateServerData = [
            'environment' => $environment,
            'skip_scripts' => $settings['skip_scripts'] ?? false,
            'oom_killer' => $settings['oom_killer'] ?? false,
            'egg' => (int) $settings['egg_id'],
            'image' => $settings['docker_image'] ?? $eggData['docker_image'],
            'startup' => $settings['startup'] ?? $eggData['startup'],
        ];

        $this->request('/servers/' . $server['id'] . '/startup', 'patch', $updateServerData);

        return true;
    }

    /**
     * @throws Exception
     */
    public function getActions(Service $service): array
    {
        $server = $this->request('/servers/external/' . $service->id)['data'] ?? [];

        return [
            [
                'type' => 'button',
                'label' => 'Go to server',
                'url' => $this->config('host') . '/server/' . $server['uuid'],
            ],
        ];
    }
}
