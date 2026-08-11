/**
 * scrapyard-io/installer — interactive logic-path canvas (git checkout only).
 * Excluded from Composer dist via .gitattributes export-ignore on docs/canvases.
 * README embeds a mermaid overview for Packagist/GitHub readers.
 */
import {
  Callout,
  Card,
  CardBody,
  CardHeader,
  CollapsibleSection,
  Divider,
  Grid,
  H1,
  H2,
  H3,
  Pill,
  Row,
  Select,
  Stack,
  Stat,
  Table,
  Text,
  computeDAGLayout,
  useCanvasState,
  useHostTheme,
} from "cursor/canvas";

type ViewId = "boot" | "new-flow" | "providers" | "execute";
type ProviderId = "all" | "metal" | "sdl3" | "open-gl" | "vulkan" | "cuda";

type GraphNode = {
  id: string;
  label: string;
  detail: string;
  kind: "boot" | "plan" | "ensure" | "branch" | "execute" | "skip";
};

type GraphEdge = {
  from: string;
  to: string;
  label?: string;
  provider?: Exclude<ProviderId, "all">;
};

const SOURCE =
  "Source: scrapyard-io/installer · bin 0.7.2 · NewApplicationFlow + PackagistReleaseWatcher";

const BOOT_NODES: GraphNode[] = [
  {
    id: "bin",
    label: "bin/scrapyard-io",
    detail: "Autoload + construct Application",
    kind: "boot",
  },
  {
    id: "app",
    label: "Console\\Application",
    detail: "doRun before any command",
    kind: "boot",
  },
  {
    id: "watch",
    label: "PackagistReleaseWatcher",
    detail: "24h cache · Packagist p2 · confirm",
    kind: "branch",
  },
  {
    id: "require",
    label: "composer global require",
    detail: "scrapyard-io/installer:^{latest} -W",
    kind: "ensure",
  },
  {
    id: "reexec",
    label: "re-exec argv",
    detail: "Find scrapyard-io · exit",
    kind: "execute",
  },
  {
    id: "cmd",
    label: "parent::doRun",
    detail: "new / list / help",
    kind: "plan",
  },
];

const BOOT_EDGES: GraphEdge[] = [
  { from: "bin", to: "app" },
  { from: "app", to: "watch" },
  { from: "watch", to: "cmd", label: "skip / decline / fail" },
  { from: "watch", to: "require", label: "confirm yes" },
  { from: "require", to: "reexec", label: "exit 0" },
  { from: "require", to: "cmd", label: "exit ≠ 0" },
];

const FLOW_NODES: GraphNode[] = [
  {
    id: "resolve",
    label: "ResolveDirectory",
    detail: "Reject existing / non-empty .",
    kind: "plan",
  },
  {
    id: "detectOs",
    label: "DetectOs",
    detail: "OperatingSystemFamily",
    kind: "plan",
  },
  {
    id: "darwinHost",
    label: "EnsureDarwinHost",
    detail: "Brew → Herd/Zephir or PIE (Darwin)",
    kind: "ensure",
  },
  {
    id: "linuxHost",
    label: "EnsureLinuxHost",
    detail: "Build tools → PIE (Linux)",
    kind: "ensure",
  },
  {
    id: "promptGpio",
    label: "PromptIntegratedCircuits",
    detail: "ICs / sensors / LEDs? skip | configure",
    kind: "branch",
  },
  {
    id: "selectGpioImpl",
    label: "SelectGpioImplementations",
    detail: "POSIX (Linux arm64) · USB serial (FTDI)",
    kind: "branch",
  },
  {
    id: "ensurePosi",
    label: "EnsurePosiExt",
    detail: "PIE or Herd php-io-extensions/posi",
    kind: "ensure",
  },
  {
    id: "selectPosixProtocols",
    label: "SelectPosixProtocols",
    detail: "uart · i2c · digital-io · spi",
    kind: "branch",
  },
  {
    id: "ensureFtdi",
    label: "EnsureFtdiExt",
    detail: "PIE or Herd php-io-extensions/ftdi",
    kind: "ensure",
  },
  {
    id: "selectFtdiProtocol",
    label: "SelectFtdiProtocol",
    detail: "uart | uart-mpsse",
    kind: "branch",
  },
  {
    id: "queueGpio",
    label: "QueueGpioPackages",
    detail: "gpio-framework + microscrap transports",
    kind: "plan",
  },
  {
    id: "detectCuda",
    label: "DetectCudaToolkit",
    detail: "Detect-only ≥12 · never install",
    kind: "plan",
  },
  {
    id: "promptTubes",
    label: "PromptTubesPackage",
    detail: "want tubes? skip | configure",
    kind: "branch",
  },
  {
    id: "promptProvider",
    label: "PromptTubesProvider",
    detail: "metal / sdl3 / open-gl / vulkan / cuda",
    kind: "branch",
  },
  {
    id: "metal",
    label: "EnsureMetalExt",
    detail: "PIE or Herd metal",
    kind: "ensure",
  },
  {
    id: "sdl3Lib",
    label: "EnsureSdl3Lib",
    detail: "Native SDL3 ≥3.4",
    kind: "ensure",
  },
  {
    id: "sdl3Ext",
    label: "EnsureSdl3Ext",
    detail: "php-io-extensions/sdl3",
    kind: "ensure",
  },
  {
    id: "oglLib",
    label: "EnsureOpenGlLib",
    detail: "Native OpenGL",
    kind: "ensure",
  },
  {
    id: "oglGlfwLib",
    label: "EnsureGlfwLib",
    detail: "OpenGL branch GLFW",
    kind: "ensure",
  },
  {
    id: "oglExt",
    label: "EnsureOpenGlExt",
    detail: "php-io-extensions/open-gl",
    kind: "ensure",
  },
  {
    id: "oglGlfwExt",
    label: "EnsureGlfwExt",
    detail: "OpenGL branch glfw",
    kind: "ensure",
  },
  {
    id: "vkLib",
    label: "EnsureVulkanLib",
    detail: "Native Vulkan",
    kind: "ensure",
  },
  {
    id: "vkGlfwLib",
    label: "EnsureGlfwLib",
    detail: "Vulkan branch GLFW",
    kind: "ensure",
  },
  {
    id: "vkExt",
    label: "EnsureVulkanExt",
    detail: "php-io-extensions/vulkan",
    kind: "ensure",
  },
  {
    id: "vkGlfwExt",
    label: "EnsureGlfwExt",
    detail: "Vulkan branch glfw",
    kind: "ensure",
  },
  {
    id: "cudaGlfwLib",
    label: "EnsureGlfwLib",
    detail: "CUDA branch GLFW",
    kind: "ensure",
  },
  {
    id: "cudaExt",
    label: "EnsureCudaExt",
    detail: "PIE always · needs toolkit",
    kind: "ensure",
  },
  {
    id: "cudaGlfwExt",
    label: "EnsureGlfwExt",
    detail: "CUDA branch glfw",
    kind: "ensure",
  },
  {
    id: "queue",
    label: "QueueTubesPackages",
    detail: "tubes + *-gfx → additional_packages; +phpdafruit-gfx if gpio-framework already planned",
    kind: "plan",
  },
  {
    id: "promptAddons",
    label: "PromptTubesAddons",
    detail: "autopen / ux?",
    kind: "branch",
  },
  {
    id: "selectAddons",
    label: "SelectTubesAddons",
    detail: "Append addon packages",
    kind: "plan",
  },
  {
    id: "planCreate",
    label: "PlanCreateProject",
    detail: "CREATE_PROJECT skeleton ^0.7",
    kind: "plan",
  },
  {
    id: "planPackages",
    label: "PlanAdditionalPackages",
    detail: "REQUIRE_COMPOSER_PACKAGES",
    kind: "plan",
  },
  {
    id: "planTubesCfg",
    label: "PlanConfigureTubes",
    detail: "WINDOW_DRIVER + config/tubes.php",
    kind: "plan",
  },
  {
    id: "execute",
    label: "ExecuteActions",
    detail: "Drain shared['actions'] in order",
    kind: "execute",
  },
];

const FLOW_EDGES: GraphEdge[] = [
  { from: "resolve", to: "detectOs" },
  { from: "detectOs", to: "darwinHost" },
  { from: "darwinHost", to: "linuxHost" },
  { from: "linuxHost", to: "promptGpio" },
  { from: "promptGpio", to: "detectCuda", label: "skip" },
  { from: "promptGpio", to: "selectGpioImpl", label: "configure" },
  { from: "selectGpioImpl", to: "ensurePosi" },
  { from: "ensurePosi", to: "selectPosixProtocols" },
  { from: "selectPosixProtocols", to: "ensureFtdi" },
  { from: "ensureFtdi", to: "selectFtdiProtocol" },
  { from: "selectFtdiProtocol", to: "queueGpio" },
  { from: "queueGpio", to: "detectCuda" },
  { from: "detectCuda", to: "promptTubes" },
  { from: "promptTubes", to: "planCreate", label: "skip" },
  { from: "promptTubes", to: "promptProvider", label: "configure" },
  { from: "promptProvider", to: "metal", label: "metal", provider: "metal" },
  { from: "promptProvider", to: "sdl3Lib", label: "sdl3", provider: "sdl3" },
  {
    from: "promptProvider",
    to: "oglLib",
    label: "open-gl",
    provider: "open-gl",
  },
  {
    from: "promptProvider",
    to: "vkLib",
    label: "vulkan",
    provider: "vulkan",
  },
  { from: "promptProvider", to: "cudaGlfwLib", label: "cuda", provider: "cuda" },
  { from: "metal", to: "queue", provider: "metal" },
  { from: "sdl3Lib", to: "sdl3Ext", provider: "sdl3" },
  { from: "sdl3Ext", to: "queue", provider: "sdl3" },
  { from: "oglLib", to: "oglGlfwLib", provider: "open-gl" },
  { from: "oglGlfwLib", to: "oglExt", provider: "open-gl" },
  { from: "oglExt", to: "oglGlfwExt", provider: "open-gl" },
  { from: "oglGlfwExt", to: "queue", provider: "open-gl" },
  { from: "vkLib", to: "vkGlfwLib", provider: "vulkan" },
  { from: "vkGlfwLib", to: "vkExt", provider: "vulkan" },
  { from: "vkExt", to: "vkGlfwExt", provider: "vulkan" },
  { from: "vkGlfwExt", to: "queue", provider: "vulkan" },
  { from: "cudaGlfwLib", to: "cudaExt", provider: "cuda" },
  { from: "cudaExt", to: "cudaGlfwExt", provider: "cuda" },
  { from: "cudaGlfwExt", to: "queue", provider: "cuda" },
  { from: "queue", to: "promptAddons" },
  { from: "promptAddons", to: "planCreate", label: "skip" },
  { from: "promptAddons", to: "selectAddons", label: "configure" },
  { from: "selectAddons", to: "planCreate" },
  { from: "planCreate", to: "planPackages" },
  { from: "planPackages", to: "planTubesCfg" },
  { from: "planTubesCfg", to: "execute" },
];

const PROVIDER_NODE_SETS: Record<Exclude<ProviderId, "all">, string[]> = {
  metal: ["metal"],
  sdl3: ["sdl3Lib", "sdl3Ext"],
  "open-gl": ["oglLib", "oglGlfwLib", "oglExt", "oglGlfwExt"],
  vulkan: ["vkLib", "vkGlfwLib", "vkExt", "vkGlfwExt"],
  cuda: ["cudaGlfwLib", "cudaExt", "cudaGlfwExt"],
};

const SHARED_AFTER_PROVIDER = [
  "queue",
  "promptAddons",
  "selectAddons",
  "planCreate",
  "planPackages",
  "planTubesCfg",
  "execute",
];

const SHARED_BEFORE_PROVIDER = [
  "resolve",
  "detectOs",
  "darwinHost",
  "linuxHost",
  "promptGpio",
  "selectGpioImpl",
  "ensurePosi",
  "selectPosixProtocols",
  "ensureFtdi",
  "selectFtdiProtocol",
  "queueGpio",
  "detectCuda",
  "promptTubes",
  "promptProvider",
];

function kindColor(
  kind: GraphNode["kind"],
  tokens: ReturnType<typeof useHostTheme>["tokens"],
): string {
  switch (kind) {
    case "boot":
      return tokens.accent.primary;
    case "branch":
      return tokens.category.yellow;
    case "ensure":
      return tokens.category.blue;
    case "execute":
      return tokens.category.green;
    case "skip":
      return tokens.text.tertiary;
    default:
      return tokens.text.secondary;
  }
}

function activeNodeIds(provider: ProviderId): Set<string> | null {
  if (provider === "all") return null;
  return new Set([
    ...SHARED_BEFORE_PROVIDER,
    ...PROVIDER_NODE_SETS[provider],
    ...SHARED_AFTER_PROVIDER,
  ]);
}

function DagView({
  nodes,
  edges,
  provider,
  nodeWidth = 148,
  nodeHeight = 44,
}: {
  nodes: GraphNode[];
  edges: GraphEdge[];
  provider: ProviderId;
  nodeWidth?: number;
  nodeHeight?: number;
}) {
  const { tokens } = useHostTheme();
  const active = activeNodeIds(provider);
  const nodeById = new Map(nodes.map((n) => [n.id, n]));

  const visibleEdges =
    provider === "all"
      ? edges
      : edges.filter((e) => {
          if (!e.provider) return true;
          return e.provider === provider;
        });

  const visibleNodeIds = new Set<string>();
  for (const e of visibleEdges) {
    visibleNodeIds.add(e.from);
    visibleNodeIds.add(e.to);
  }
  // Keep roots that only feed filtered edges
  for (const n of nodes) {
    if (visibleNodeIds.has(n.id)) continue;
    if (active?.has(n.id)) visibleNodeIds.add(n.id);
  }

  const layoutNodes = nodes
    .filter((n) => visibleNodeIds.has(n.id))
    .map((n) => ({ id: n.id }));
  const layoutEdges = visibleEdges.map((e) => ({ from: e.from, to: e.to }));

  const layout = computeDAGLayout({
    nodes: layoutNodes,
    edges: layoutEdges,
    direction: "vertical",
    nodeWidth,
    nodeHeight,
    rankGap: 56,
    nodeGap: 28,
    padding: 20,
  });

  const pos = new Map(layout.nodes.map((n) => [n.id, n]));
  const edgeLabelMap = new Map(
    visibleEdges.map((e) => [`${e.from}->${e.to}`, e.label]),
  );

  return (
    <div
      style={{
        width: "100%",
        overflow: "auto",
        border: `1px solid ${tokens.stroke.tertiary}`,
        borderRadius: 8,
        background: tokens.bg.elevated,
      }}
    >
      <svg width={layout.width} height={layout.height} style={{ display: "block" }}>
        {layout.ranks.map((rank) => (
          <rect
            key={`rank-${rank.rank}`}
            x={rank.x}
            y={rank.y}
            width={rank.width}
            height={rank.height}
            fill={tokens.fill.tertiary}
            opacity={0.9}
            rx={6}
          />
        ))}

        {layout.edges.map((edge, i) => {
          const midY = (edge.sourceY + edge.targetY) / 2;
          const dimmed =
            active !== null &&
            (!active.has(edge.from) || !active.has(edge.to));
          const stroke = dimmed
            ? tokens.stroke.tertiary
            : tokens.stroke.primary;
          const label = edgeLabelMap.get(`${edge.from}->${edge.to}`);
          return (
            <g key={`e-${i}`}>
              <path
                d={`M ${edge.sourceX} ${edge.sourceY} C ${edge.sourceX} ${midY}, ${edge.targetX} ${midY}, ${edge.targetX} ${edge.targetY}`}
                fill="none"
                stroke={stroke}
                strokeWidth={dimmed ? 1 : 1.5}
                opacity={dimmed ? 0.35 : 1}
              />
              {label ? (
                <text
                  x={(edge.sourceX + edge.targetX) / 2}
                  y={midY - 4}
                  textAnchor="middle"
                  fill={tokens.text.tertiary}
                  fontSize={10}
                  opacity={dimmed ? 0.4 : 1}
                >
                  {label}
                </text>
              ) : null}
            </g>
          );
        })}

        {layout.nodes.map((n) => {
          const meta = nodeById.get(n.id);
          if (!meta) return null;
          const dimmed = active !== null && !active.has(n.id);
          const accent = kindColor(meta.kind, tokens);
          return (
            <g key={n.id} opacity={dimmed ? 0.28 : 1}>
              <rect
                x={n.x}
                y={n.y}
                width={nodeWidth}
                height={nodeHeight}
                rx={6}
                fill={tokens.bg.editor}
                stroke={accent}
                strokeWidth={1.5}
              />
              <text
                x={n.x + nodeWidth / 2}
                y={n.y + 17}
                textAnchor="middle"
                fill={tokens.text.primary}
                fontSize={11}
                fontWeight={600}
              >
                {meta.label}
              </text>
              <text
                x={n.x + nodeWidth / 2}
                y={n.y + 32}
                textAnchor="middle"
                fill={tokens.text.tertiary}
                fontSize={9}
              >
                {meta.detail.length > 28
                  ? `${meta.detail.slice(0, 27)}…`
                  : meta.detail}
              </text>
            </g>
          );
        })}
      </svg>
    </div>
  );
}

export default function ScrapyardInstallerLogicPath() {
  const { tokens } = useHostTheme();
  const [view, setView] = useCanvasState<ViewId>("view", "new-flow");
  const [provider, setProvider] = useCanvasState<ProviderId>("provider", "all");

  return (
    <Stack gap={20} style={{ padding: 24, maxWidth: 1180 }}>
      <Stack gap={8}>
        <H1>scrapyard-io/installer logic path</H1>
        <Text tone="secondary">
          CLI boot watcher → PocketFlow plan graph for `scrapyard-io new` →
          shared actions drain. Filter a Tubes provider to highlight one ensure
          chain in the DAG.
        </Text>
        <Text tone="tertiary" size="small">
          {SOURCE}
        </Text>
        <Row gap={8} wrap>
          <Pill tone="info">PocketFlow plan→execute</Pill>
          <Pill tone="neutral">Darwin + Linux host chain</Pill>
          <Pill tone="warning">CUDA detect-only</Pill>
        </Row>
      </Stack>

      <Grid columns={4} gap={12}>
        <Stat value="1" label="Custom command (new)" />
        <Stat value="5" label="Tubes providers" tone="info" />
        <Stat value="6" label="InstallActionType cases" />
        <Stat value="24h" label="Packagist check cache" />
      </Grid>

      <Row gap={12} align="end" wrap>
        <Stack gap={4} style={{ minWidth: 220 }}>
          <Text size="small" tone="secondary">
            View
          </Text>
          <Select
            value={view}
            onChange={(v) => setView(v as ViewId)}
            options={[
              { value: "boot", label: "1 · CLI boot + release watcher" },
              { value: "new-flow", label: "2 · NewApplicationFlow DAG" },
              { value: "providers", label: "3 · Provider ensure chains" },
              { value: "execute", label: "4 · Actions → executors" },
            ]}
          />
        </Stack>
        {(view === "new-flow" || view === "providers") && (
          <Stack gap={4} style={{ minWidth: 200 }}>
            <Text size="small" tone="secondary">
              Highlight provider
            </Text>
            <Select
              value={provider}
              onChange={(v) => setProvider(v as ProviderId)}
              options={[
                { value: "all", label: "All branches" },
                { value: "metal", label: "metal (Darwin)" },
                { value: "sdl3", label: "sdl3" },
                { value: "open-gl", label: "open-gl" },
                { value: "vulkan", label: "vulkan" },
                { value: "cuda", label: "cuda (Linux + toolkit)" },
              ]}
            />
          </Stack>
        )}
      </Row>

      {view === "boot" && (
        <Stack gap={12}>
          <H2>CLI boot</H2>
          <Callout tone="info" title="Runs before every interactive command">
            Skip when non-interactive, completion, env opt-out, or installed
            version is `dev`. On confirm: `composer global require` (not update)
            so `^0.6` can widen to `^0.7`, then re-exec the same argv.
          </Callout>
          <DagView nodes={BOOT_NODES} edges={BOOT_EDGES} provider="all" />
          <Table
            headers={["Skip / branch", "Result"]}
            rows={[
              [
                "SCRAPYARD_IO_INSTALLER_NO_UPDATE_CHECK=1",
                "Skip watcher",
              ],
              ["!interactive or completion", "Skip watcher"],
              ["installed is *-dev / not semver", "Skip watcher"],
              ["Packagist newer + confirm yes", "require → re-exec → exit"],
              ["confirm no / require fails", "Continue current binary"],
            ]}
            striped
          />
        </Stack>
      )}

      {view === "new-flow" && (
        <Stack gap={12}>
          <H2>NewApplicationFlow</H2>
          <Text tone="secondary" size="small">
            Darwin and Linux host nodes are always wired (`default` edges); each
            node no-ops when OS does not match. Provider branches are real
            PocketFlow successors from PromptTubesProvider.
          </Text>
          <Row gap={8} wrap>
            <Pill tone="neutral" size="sm">
              plan
            </Pill>
            <Text size="small" tone="tertiary">
              queue actions
            </Text>
            <Pill tone="info" size="sm">
              ensure
            </Pill>
            <Text size="small" tone="tertiary">
              host / lib / ext
            </Text>
            <Pill tone="warning" size="sm">
              branch
            </Pill>
            <Text size="small" tone="tertiary">
              skip | configure | provider
            </Text>
            <Pill tone="success" size="sm">
              execute
            </Pill>
            <Text size="small" tone="tertiary">
              drain actions
            </Text>
          </Row>
          <DagView
            nodes={FLOW_NODES}
            edges={FLOW_EDGES}
            provider={provider}
            nodeWidth={150}
            nodeHeight={46}
          />
        </Stack>
      )}

      {view === "providers" && (
        <Stack gap={12}>
          <H2>Provider ensure chains</H2>
          <Text tone="secondary" size="small">
            What gets planned when a Tubes provider is chosen (missing pieces
            only). All converge on QueueTubesPackages.
          </Text>
          <Grid columns={2} gap={12}>
            <Card>
              <CardHeader trailing={<Pill size="sm">metal</Pill>}>
                Darwin default
              </CardHeader>
              <CardBody>
                <Text size="small">metal ext → queue tubes + metal-gfx</Text>
                <Text tone="tertiary" size="small">
                  WINDOW_DRIVER=metal · listed Darwin only
                </Text>
              </CardBody>
            </Card>
            <Card>
              <CardHeader trailing={<Pill size="sm">sdl3</Pill>}>
                SDL3
              </CardHeader>
              <CardBody>
                <Text size="small">
                  SDL3 lib (≥3.4) → sdl3 ext → queue tubes + sdl3-gfx
                </Text>
                <Text tone="tertiary" size="small">
                  apt then source-build on Linux if apt too old
                </Text>
              </CardBody>
            </Card>
            <Card>
              <CardHeader trailing={<Pill size="sm">open-gl</Pill>}>
                OpenGL
              </CardHeader>
              <CardBody>
                <Text size="small">
                  OpenGL lib → GLFW lib → opengl ext → glfw ext → ogx
                </Text>
                <Text tone="tertiary" size="small">
                  Linux Tubes default provider
                </Text>
              </CardBody>
            </Card>
            <Card>
              <CardHeader trailing={<Pill size="sm">vulkan</Pill>}>
                Vulkan
              </CardHeader>
              <CardBody>
                <Text size="small">
                  Vulkan lib → GLFW → vulkan ext → glfw ext → vulkan-gfx
                </Text>
              </CardBody>
            </Card>
            <Card>
              <CardHeader
                trailing={
                  <Pill tone="warning" size="sm">
                    cuda
                  </Pill>
                }
              >
                CUDA
              </CardHeader>
              <CardBody>
                <Text size="small">
                  GLFW → cuda ext (PIE always, never Herd) → glfw → cuda-gfx
                </Text>
                <Text tone="tertiary" size="small">
                  Hidden unless Linux + Toolkit ≥12 detected
                </Text>
              </CardBody>
            </Card>
          </Grid>
          <DagView
            nodes={FLOW_NODES}
            edges={FLOW_EDGES}
            provider={provider === "all" ? "open-gl" : provider}
          />
        </Stack>
      )}

      {view === "execute" && (
        <Stack gap={12}>
          <H2>Plan → ExecuteActionsNode</H2>
          <Callout tone="neutral" title="Two-phase model">
            Nodes only append to `shared['actions']`. ExecuteActionsNode walks
            that list once after planning finishes — create-project always runs
            after native/ext ensure actions when Tubes was selected.
          </Callout>
          <Table
            headers={["InstallActionType", "Executor", "Typical order"]}
            columnAlign={["left", "left", "right"]}
            rows={[
              [
                "ensure_native_library",
                "NativeDependencyInstaller",
                "1",
              ],
              ["install_pie_extension", "PieExtensionInstaller", "2"],
              ["install_herd_extension", "HerdExtensionInstaller", "2 (Herd)"],
              ["create_project", "ComposerProjectCreator", "3"],
              [
                "require_composer_packages",
                "ComposerPackageInstaller",
                "4",
              ],
              ["configure_tubes_defaults", "TubesConfigWriter", "5"],
            ]}
            striped
          />
          <Divider />
          <H3>Packages queued by provider</H3>
          <Table
            headers={["Provider", "Composer packages", "WINDOW_DRIVER"]}
            rows={[
              ["metal", "tubes + metal-gfx:^0.7.0", "metal"],
              ["sdl3", "tubes + sdl3-gfx:^0.7.0", "sdl3"],
              ["open-gl", "tubes + ogx:^0.7.0", "open-gl"],
              ["vulkan", "tubes + vulkan-gfx:^0.7.0", "vulkan"],
              ["cuda", "tubes + cuda-gfx:^0.7.0", "cuda"],
              ["addons", "autopen / ux :^0.7.0", "(unchanged)"],
            ]}
            striped
          />
        </Stack>
      )}

      <CollapsibleSection title="Gating enums" defaultOpen={false}>
        <Table
          headers={["Enum", "Gates"]}
          rows={[
            [
              "TubesPromptAction",
              "PocketFlow edges skip | configure (tubes + addons)",
            ],
            [
              "TubesGraphicsProvider",
              "Provider edges; isSelectableOn / isListedOn by OS + cuda_available",
            ],
            [
              "OperatingSystemFamily",
              "Host bootstrap; supportsTubesPrompt = Darwin | Linux",
            ],
            ["InstallActionType", "ExecuteActionsNode dispatch"],
            ["PhpIoExtension", "PIE package / Herd script mapping"],
            ["NativeLibrary", "opengl / glfw / sdl3 / vulkan / cuda-toolkit (detect-only)"],
            ["CudaToolkitVersion", "MINIMUM 12.0 for CUDA listing"],
            ["InstallerPackage", "Packagist identity + NO_UPDATE_CHECK env"],
            [
              "InstallerReleaseChannel",
              "Cache TTL 86400s · HTTP timeout 3s",
            ],
          ]}
          striped
        />
      </CollapsibleSection>

      <Text tone="tertiary" size="small">
        Node colors: boot accent · branch warning · ensure info · execute
        success · plan secondary. Dimmed nodes are outside the selected provider
        path.
      </Text>
    </Stack>
  );
}
