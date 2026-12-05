/* Synthetic-only Linux launcher. No production service or deployment binding. */
#define _GNU_SOURCE
#include <errno.h>
#include <fcntl.h>
#include <linux/audit.h>
#include <linux/filter.h>
#include <linux/seccomp.h>
#include <stddef.h>
#include <signal.h>
#include <stdlib.h>
#include <sys/file.h>
#include <sys/prctl.h>
#include <sys/resource.h>
#include <sys/stat.h>
#include <sys/syscall.h>
#include <sys/time.h>
#include <unistd.h>

static void deny(void) { _exit(125); }
static long number(const char *s, long max) {
    char *end;
    errno = 0;
    long n = strtol(s, &end, 10);
    if (errno || *s == '\0' || *end != '\0' || n < 1 || n > max) deny();
    return n;
}
#define DENY(n) BPF_JUMP(BPF_JMP|BPF_JEQ|BPF_K,(n),0,1), BPF_STMT(BPF_RET|BPF_K,SECCOMP_RET_ERRNO|EPERM)
int main(int argc, char **argv) {
    if (argc != 5 || argv[3][0] != '/' || argv[4][0] != '/') deny();
    long parent = number(argv[1], 2147483647L);
    long ms = number(argv[2], 60000);
    /* Parent death before or during setup must not orphan the worker. */
    if (prctl(PR_SET_PDEATHSIG, SIGKILL) || getppid() != parent) deny();
    struct stat s;
    if (fstat(3, &s) || !S_ISREG(s.st_mode) || (s.st_mode & 0777) != 0600
        || flock(3, LOCK_EX|LOCK_NB) || fcntl(3, F_SETFD, 0)) deny();
    /* Keep only stdin/stdout/stderr and the inherited admission descriptor. */
    if (syscall(SYS_close_range, 4U, ~0U, 0)) deny();
    struct rlimit core = {0, 0};
    /* Synthetic fixture ceiling only: deliberately above the prior 54.5 MiB
       PHP allocated-peak observation, includes mappings; never a production
       budget. One admitted child in the HTTP fixture. */
    struct rlimit address_space = {512UL * 1024UL * 1024UL, 512UL * 1024UL * 1024UL};
    if (setrlimit(RLIMIT_CORE, &core) || setrlimit(RLIMIT_AS,&address_space)
        || prctl(PR_SET_NO_NEW_PRIVS,1,0,0,0)) deny();
#if defined(__x86_64__)
#define ARCH AUDIT_ARCH_X86_64
#elif defined(__aarch64__)
#define ARCH AUDIT_ARCH_AARCH64
#else
#error unsupported architecture
#endif
    struct sock_filter filter[] = {
        BPF_STMT(BPF_LD|BPF_W|BPF_ABS,offsetof(struct seccomp_data,arch)),
        BPF_JUMP(BPF_JMP|BPF_JEQ|BPF_K,ARCH,1,0),
        BPF_STMT(BPF_RET|BPF_K,SECCOMP_RET_KILL_PROCESS),
        BPF_STMT(BPF_LD|BPF_W|BPF_ABS,offsetof(struct seccomp_data,nr)),
#if defined(__x86_64__)
        BPF_JUMP(BPF_JMP|BPF_JGE|BPF_K,0x40000000,0,1),
        BPF_STMT(BPF_RET|BPF_K,SECCOMP_RET_KILL_PROCESS),
#endif
        DENY(SYS_clone),
#ifdef SYS_clone3
        DENY(SYS_clone3),
#endif
#ifdef SYS_fork
        DENY(SYS_fork),
#endif
#ifdef SYS_vfork
        DENY(SYS_vfork),
#endif
        DENY(SYS_unshare), DENY(SYS_setns), DENY(SYS_ptrace),
        DENY(SYS_process_vm_readv), DENY(SYS_process_vm_writev),
        BPF_STMT(BPF_RET|BPF_K,SECCOMP_RET_ALLOW)
    };
    struct sock_fprog prog = {.len=(unsigned short)(sizeof(filter)/sizeof(filter[0])), .filter=filter};
    if (prctl(PR_SET_SECCOMP,SECCOMP_MODE_FILTER,&prog)) deny();
    /* Secondary deadline; the parent also enforces its monotonic deadline.
       Not a proof of a bounded uninterruptible kernel wait. */
    struct itimerval timer = {.it_value={.tv_sec=ms/1000,.tv_usec=(ms%1000)*1000}};
    if (setitimer(ITIMER_REAL,&timer,NULL)) deny();
    char *const child[] = {argv[3], "-d", "display_errors=0", "-d", "auto_prepend_file=", "-d", "auto_append_file=", argv[4], NULL};
    execv(argv[3],child);
    deny();
}
